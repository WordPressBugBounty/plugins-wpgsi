// New / edit sheet table: choose a spreadsheet and tab, see a preview, hide columns.
// Data and texts come from showData (Wpgsi_Show::wpgsi_show_enqueue_scripts). Search, sort and pages: wpgsi-table-core.js.
(function(){
    var element = document.getElementById('wpgsi-show');
    if(! element || typeof showData === 'undefined'){
        return;
    }
    var core = WpgsiTableCore;

    // Posts to admin-ajax and gives back [ok, data or message]
    function post(data){
        data.nonce = showData.nonce;
        return fetch(showData.wpgsiAJAXurl, {
            method: 'post',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
            body: new URLSearchParams(data).toString()
        }).then(function(response){
            return response.json();
        }).then(function(response){
            return Array.isArray(response) ? response : [false, showData.text.failed];
        }).catch(function(){
            return [false, showData.text.failed];
        });
    }

    function readList(json){
        var list = null;
        try {
            list = JSON.parse(json);
        } catch(e) {
            list = null;
        }
        return Object.assign({}, list);
    }

    new Vue({
        el: element,
        data: {
            spreadsheets: readList(showData.googleSheetsDetails),   // {spreadsheet ID: [name, {tab ID: name} or null when not loaded]}
            spreadsheetID: showData.saved.spreadsheetID,
            worksheetID: showData.saved.worksheetID,
            name: showData.saved.name,
            syncFrequency: showData.saved.syncFrequency,
            perPage: showData.saved.showNumberOfRows,
            hidden: showData.saved.disableColumns.map(Number),      // columns left out on the site, 0 is the first
            titles: [],
            rows: [],
            search: '',
            sortColumn: -1,
            sortDir: 'asc',
            page: 1,
            loading: false,
            message: { text: showData.error, error: !! showData.error },
            text: showData.text
        },
        computed: {
            // The saved spreadsheet and tab stay in the lists when Google does not list them (any more)
            spreadsheetList: function(){
                var list = Object.keys(this.spreadsheets).map(function(id){ return { value: id, label: this.spreadsheets[id][0] }; }, this);
                var saved = showData.saved;
                if(saved.spreadsheetID && ! this.spreadsheets[saved.spreadsheetID]){
                    list.push({ value: saved.spreadsheetID, label: saved.spreadsheetName });
                }
                return WpgsiFormCore.markSameNames(list, this.text.sameName);
            },
            tabs: function(){
                return (this.spreadsheets[this.spreadsheetID] || [])[1] || {};
            },
            tabList: function(){
                var tabs = this.tabs, saved = showData.saved;
                var list = Object.keys(tabs).map(function(id){ return { id: id, name: tabs[id] }; });
                if(saved.worksheetID !== '' && this.spreadsheetID === saved.spreadsheetID && tabs[saved.worksheetID] === undefined){
                    list.push({ id: saved.worksheetID, name: saved.worksheetName });
                }
                return list;
            },
            spreadsheetName: function(){
                var id = this.spreadsheetID;
                return (this.spreadsheetList.filter(function(item){ return item.value === id; })[0] || { label: '' }).label;
            },
            worksheetName: function(){
                var id = this.worksheetID;
                return (this.tabList.filter(function(tab){ return tab.id === id; })[0] || { name: '' }).name;
            },
            defaultName: function(){
                return this.worksheetName ? this.spreadsheetName + ' – ' + this.worksheetName : '';
            },
            // Google leaves out empty cells at the end, so rows can be longer or shorter than the titles
            columnCount: function(){
                return this.rows.reduce(function(most, row){ return Math.max(most, row.length); }, this.titles.length);
            },
            pageInfo: function(){
                return core.paginate(core.sortRows(core.filterRows(this.rows, this.search), this.sortColumn, this.sortDir), this.page, this.perPage);
            },
            showing: function(){
                return this.text.showing.replace('%1$s', this.pageInfo.from).replace('%2$s', this.pageInfo.to).replace('%3$s', this.pageInfo.total);
            }
        },
        watch: {
            search: function(){ this.page = 1; },
            perPage: function(){ this.page = 1; }
        },
        methods: {
            say: function(text, error){
                this.message = { text: text, error: !! error };
            },
            clearPreview: function(){
                this.titles     = [];
                this.rows       = [];
                this.search     = '';
                this.sortColumn = -1;
                this.page       = 1;
            },
            pickSpreadsheet: function(){
                var self = this;
                this.worksheetID = '';
                this.hidden      = [];
                this.clearPreview();
                this.say('');
                this.request++;
                this.loading = false;
                if(this.spreadsheetID){
                    this.loadTabs(function(){
                        self.worksheetID = (self.tabList[0] || { id: '' }).id;
                        self.loadRows();
                    });
                }
            },
            pickTab: function(){
                this.hidden = [];
                this.loadRows();
            },
            // In a big account the tabs are loaded when the spreadsheet is chosen
            loadTabs: function(done){
                var self = this, id = this.spreadsheetID, request = ++this.request;
                if(! this.spreadsheets[id] || this.spreadsheets[id][1]){
                    done();
                    return;
                }
                this.loading = true;
                this.say(this.text.loading);
                post({ action: 'wpgsi_worksheetList', SpreadsheetID: id }).then(function(response){
                    if(response[0]){
                        Vue.set(self.spreadsheets[id], 1, Object.assign({}, response[1]));
                    }
                    if(request !== self.request){
                        return;
                    }
                    self.loading = false;
                    self.say(response[0] ? '' : String(response[1]), ! response[0]);
                    if(response[0]){
                        done();
                    }
                });
            },
            // Preview of the tab. An answer that arrives after another tab was chosen is ignored.
            loadRows: function(){
                var self = this, request = ++this.request;
                this.clearPreview();
                this.loading = false;
                this.say('');
                if(this.worksheetID === ''){
                    return;
                }
                this.loading = true;
                this.say(this.text.loading);
                post({ action: 'wpgsi_ajaxWorksheetData', spreadsheetID: this.spreadsheetID, worksheetName: this.worksheetName }).then(function(response){
                    if(request !== self.request){
                        return;
                    }
                    self.loading = false;
                    if(! response[0]){
                        self.say(String(response[1]), true);
                        return;
                    }
                    self.say('');
                    self.titles = response[1][0] || [];
                    self.rows   = response[1].slice(1);
                });
            },
            // After sharing a spreadsheet: the newest list, without leaving the page
            refreshSpreadsheets: function(){
                var self = this;
                this.loading = true;
                this.say(this.text.refreshing);
                post({ action: 'wpgsi_spreadsheetList' }).then(function(response){
                    self.loading = false;
                    if(response[0]){
                        self.spreadsheets = Object.assign({}, response[1]);
                    }
                    self.say(response[0] ? self.text.refreshed : String(response[1]), ! response[0]);
                });
            },
            cell: function(row, column){
                return row[column] === undefined || row[column] === null ? '' : row[column];
            },
            sortBy: function(column){
                this.sortDir    = (this.sortColumn === column && this.sortDir === 'asc') ? 'desc' : 'asc';
                this.sortColumn = column;
            },
            arrow: function(column){
                return this.sortColumn === column ? (this.sortDir === 'asc' ? '▲' : '▼') : '';
            },
            isHidden: function(column){
                return this.hidden.indexOf(column) !== -1;
            },
            toggleColumn: function(column){
                if(this.isHidden(column)){
                    this.hidden = this.hidden.filter(function(item){ return item !== column; });
                } else if(this.hidden.length >= this.columnCount - 1){
                    this.say(this.text.oneColumn, true);
                } else {
                    this.hidden = this.hidden.concat(column);
                }
            },
            submitForm: function(event){
                var problem = ! this.spreadsheetID ? this.text.needSpreadsheet : (this.worksheetID === '' ? this.text.needTab : '');
                if(problem){
                    event.preventDefault();
                    this.say(problem, true);
                    document.getElementById(this.spreadsheetID ? 'wpgsiShowTab' : 'wpgsiShowSpreadsheet').focus();
                }
            }
        },
        created: function(){
            this.request = 0;
        },
        mounted: function(){
            // Edit page: the saved tab, with its hidden columns
            if(this.spreadsheetID){
                this.loadTabs(this.loadRows);
            }
        }
    });
})();
