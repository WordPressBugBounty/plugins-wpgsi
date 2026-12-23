//  JS code for wpgsi: the new / edit integration pages, a sheet editor (one Vue app for both pages).
//  Placeholders, formats, conditions, example rows and column matching are in wpgsi-form-core.js (tested without a browser).

// PHP sends lists as JSON text; an empty PHP array arrives as [], which is read as {}
function wpgsiJson(json){
    var data = null;
    try {
        data = JSON.parse(json || '{}');
    } catch(e) {
        data = null;
    }
    return Object.assign({}, data);
}

// Integration options (Professional): update existing row, conditions, formats, worksheet routing
function wpgsiOptionsData(){
    var options = wpgsiJson(frontEnd.Options);
    return {
        upsertKey: options.upsertKey || '',
        match: options.match === 'any' ? 'any' : 'all',
        conditions: Array.isArray(options.conditions) ? options.conditions : [],
        formats: (options.formats && ! Array.isArray(options.formats)) ? options.formats : {},
        routing: options.routing || '',
        routingField: options.routingField || '',
        conflict: options.conflict || 'sheet'
    };
}

// Searchable list in groups: events and spreadsheets
var wpgsiPicker = {
    props: ['groups', 'selected', 'placeholder', 'empty'],
    data: function(){
        return { query: '' };
    },
    computed: {
        found: function(){
            var query = this.query.trim().toLowerCase();
            return this.groups.map(function(group){
                var all = query && String(group.label).toLowerCase().indexOf(query) !== -1;
                return {
                    label: group.label,
                    items: group.items.filter(function(item){
                        return ! query || all || (item.label + ' ' + (item.note || '')).toLowerCase().indexOf(query) !== -1;
                    })
                };
            }).filter(function(group){ return group.items.length; });
        }
    },
    mounted: function(){
        this.$refs.search.focus({ preventScroll: true });
    },
    template: '<div class="wpgsi-picker">' +
        '<input type="search" ref="search" v-model="query" :placeholder="placeholder" :aria-label="placeholder" @keydown.enter.prevent>' +
        '<div class="wpgsi-picker-list">' +
            '<div v-for="group in found" :key="group.label">' +
                '<strong v-if="group.label">{{ group.label }}</strong>' +
                '<button type="button" v-for="item in group.items" :key="item.value" :class="{ \'is-selected\': item.value === selected }" @click="$emit(\'pick\', item.value)">{{ item.label }}<small v-if="item.note">{{ item.note }}</small></button>' +
            '</div>' +
            '<p v-if="! found.length">{{ empty }}</p>' +
        '</div>' +
    '</div>'
};

var wpgsiFormComputed = {
    // An event is chosen and the columns are loaded: the row can be filled
    ready(){
        return !! (this.DataSourceID && this.ActiveColumn && ! this.Loading);
    },
    Fields(){
        return this.DataSourceFields[this.DataSourceID] || {};
    },
    EventLabel(){
        return this.DataSourceTitles[this.DataSourceID] || this.DataSource;
    },
    EventGroups(){
        return WpgsiFormCore.groupEvents(this.DataSourceTitles, this.Text.other, this.Text.database, this.Text.customTypes);
    },
    SpreadsheetGroups(){
        var items = [];
        for(var id in this.GoogleSpreadsheets){
            items.push({value: id, label: this.GoogleSpreadsheets[id][0], note: Object.values(this.GoogleSpreadsheets[id][1] || {}).join(', ')});
        }
        return [{label: '', items: WpgsiFormCore.markSameNames(items, this.Text.sameName)}];
    },
    // Tabs of the chosen spreadsheet. The saved tab stays visible when Google's list could not be loaded.
    Tabs(){
        var list = this.GoogleSpreadsheets[this.SpreadsheetID] ? this.GoogleSpreadsheets[this.SpreadsheetID][1] || {} : {};
        var tabs = Object.keys(list).map(function(id){ return {id: String(id), name: list[id]}; });
        var current = String(this.WorksheetID);
        if(this.Worksheet && ! tabs.some(function(tab){ return tab.id === current; })){
            tabs.push({id: current, name: this.Worksheet});
        }
        return tabs;
    },
    MonthTab(){
        var now = new Date();
        return (this.Worksheet || 'Sheet1') + '-' + now.getFullYear() + '-' + ('0' + (now.getMonth() + 1)).slice(-2);
    },
    TargetTab(){
        if(this.Options.routing === 'monthly'){
            return this.MonthTab;
        }
        if(this.Options.routing === 'field' && this.Options.routingField){
            return this.Text.namedBy + ' ' + WpgsiFormCore.fieldLabel(this.Fields[this.Options.routingField] || this.Options.routingField);
        }
        return this.Worksheet;
    },
    Columns(){
        var columns = [];
        for(var letter in this.WorksheetColumnsTitle){
            columns.push({
                letter: letter,
                title: WpgsiFormCore.decodeTitle(this.WorksheetColumnsTitle[letter]),
                parts: WpgsiFormCore.cellParts(this.Relations[letter], this.Fields, this.FormatLabels)
            });
        }
        return columns;
    },
    // Before a sheet is chosen the grid shows empty columns A to H
    GridColumns(){
        return this.Columns.length ? this.Columns : 'ABCDEFGH'.split('').map(function(letter){ return {letter: letter, title: '', parts: []}; });
    },
    GridWidth(){
        return (100 + this.GridColumns.length * 150) + 'px';
    },
    ActiveFields(){
        var active = this.ActiveColumn;
        var column = this.Columns.filter(function(item){ return item.letter === active; })[0];
        return column ? column.parts.filter(function(part){ return part.type === 'field'; }) : [];
    },
    Examples(){
        return WpgsiFormCore.exampleEvents(this.Fields, this.Options);
    },
    // Rows 3 and below: made-up examples of what would be sent, then empty rows
    GridRows(){
        var rows = [], columns = this.GridColumns.length, total = columns > 60 ? 5 : (columns > 26 ? 14 : 40);
        for(var i = 0; i < total; i++){
            rows.push(this.gridRow(i, (this.ready && this.Filled) ? this.Examples[i] : null));
        }
        return rows;
    },
    // Every field in groups with a heading (also used by the select boxes of the rules)
    FieldGroups(){
        return WpgsiFormCore.groupFields(this.Fields, {
            main: this.Text.groupMain, billing: this.Text.groupBilling, shipping: this.Text.groupShipping,
            items: this.Text.groupItems, dates: this.Text.groupDates, meta: this.Text.groupMeta
        });
    },
    // The groups that fit the search, with an example value for each field
    FieldList(){
        var self = this, query = this.FieldQuery.trim().toLowerCase();
        return this.FieldGroups.map(function(group){
            var all = query && group.label.toLowerCase().indexOf(query) !== -1;
            return {
                label: group.label,
                items: group.items.filter(function(field){
                    return ! query || all || (field.id + ' ' + field.label + ' ' + self.Fields[field.id]).toLowerCase().indexOf(query) !== -1;
                }).map(function(field){
                    return {id: field.id, label: field.label, sample: WpgsiFormCore.sampleValue(field.id, self.Fields[field.id], 0)};
                })
            };
        }).filter(function(group){ return group.items.length; });
    },
    // Changes in the sheet can come back to the site: only then the "disagree" rule makes sense
    CanSyncBack(){
        return WpgsiFormCore.canSyncBack(this.DataSourceID, this.DataSourceTitles[this.DataSourceID]);
    },
    // Only used on the page of a site without a licence
    NeedsLicence(){
        return WpgsiFormCore.needsLicence(this.DataSourceID);
    },
    FieldsHint(){
        if(! this.DataSourceID){
            return this.Text.hintEvent;
        }
        return this.ready ? this.Text.hintInsert.replace('%s', this.ActiveColumn + '2') : this.Text.hintSheet;
    },
    Filled(){
        var self = this;
        return this.Columns.filter(function(column){ return self.relation(column.letter).trim() !== ''; }).length;
    },
    RuleCount(){
        return WpgsiFormCore.activeConditions(this.Options).length + (this.Options.upsertKey ? 1 : 0) + (this.Options.routing ? 1 : 0) + (this.Options.conflict !== 'sheet' ? 1 : 0);
    },
    Status(){
        if(! this.ready){
            return this.Text.nothingWritten;
        }
        if(this.Columns.every(function(column){ return ! column.title.trim(); })){
            return this.Text.noTitles;
        }
        return this.Text.filled.replace('%1$s', this.Filled).replace('%2$s', this.Columns.length) + ' · ' + this.Text.nothingWritten;
    },
    Message(){
        if(this.Notice.text){
            return this.Notice;
        }
        return {text: this.Dirty ? this.Text.notSaved : '', error: false};
    }
};

var wpgsiFormMethods = {
    relation(letter){
        return WpgsiFormCore.relationText(this.Relations[letter]);
    },
    setRelation(letter, text){
        Vue.set(this.Relations, letter, text);
    },
    gridRow(index, example){
        var self = this;
        return {
            number: index + 3,
            skipped: !! example && ! example.sent,
            note: example ? (example.sent ? this.Text.example : this.Text.skipped) : '',
            cells: this.GridColumns.map(function(column){
                return example ? WpgsiFormCore.buildCell(self.Relations[column.letter], example.data, self.Options.formats[column.letter], self.FormatLabels, self.FieldFormats) : '';
            })
        };
    },
    changed(){
        this.Dirty  = true;
        this.Notice = {text: '', error: false};
    },
    toggleMenu(menu){
        this.OpenMenu = this.OpenMenu === menu ? '' : menu;
    },

    // ----------------------------------------------------------------
    // Event, spreadsheet and tab. What was filled in is kept in Drafts, so going back to a tab or event restores it.
    // ----------------------------------------------------------------
    draftKey(){
        return [this.DataSourceID, this.SpreadsheetID, this.WorksheetID].join('|');
    },
    saveDraft(){
        this.Drafts['row|' + this.draftKey()]       = {Relations: this.Relations, formats: this.Options.formats, upsertKey: this.Options.upsertKey};
        this.Drafts['source|' + this.DataSourceID] = {conditions: this.Options.conditions, routingField: this.Options.routingField};
    },
    loadDraft(){
        var row    = this.Drafts['row|' + this.draftKey()] || {};
        var source = this.Drafts['source|' + this.DataSourceID] || {};
        this.Relations            = row.Relations || {};
        this.Options.formats      = row.formats || {};
        this.Options.upsertKey    = row.upsertKey || '';
        this.Options.conditions   = source.conditions || [];
        this.Options.routingField = source.routingField || '';
        this.Carets               = {};
    },
    pickEvent(id){
        this.OpenMenu = '';
        if(id === this.DataSourceID){
            return;
        }
        // A different event has different fields, so the row and the conditions start again. Events of the same plugin
        // share most fields: there, what fits stays (a copy is mostly made for another event).
        this.saveDraft();
        var same   = WpgsiFormCore.sameSource(this.DataSourceID, id);
        var before = {
            Relations: this.Relations, formats: this.Options.formats, upsertKey: this.Options.upsertKey,
            conditions: this.Options.conditions, routingField: this.Options.routingField
        };
        this.DataSourceID = id;
        this.DataSource   = this.DataSourceTitles[id] || '';
        this.FieldQuery   = '';
        if(! same || this.Drafts['row|' + this.draftKey()] || this.Drafts['source|' + id]){
            this.loadDraft();
            return;
        }
        var result = WpgsiFormCore.keepFields(before, this.Fields, this.FormatLabels);
        this.Relations            = result.Relations;
        this.Options.formats      = result.formats;
        this.Options.upsertKey    = result.upsertKey;
        this.Options.conditions   = result.conditions;
        this.Options.routingField = result.routingField;
        this.Carets               = {};
        if(result.kept || result.cleared){
            // After the watchers, which clear the notice
            this.$nextTick(function(){
                this.Notice = {text: this.Text.eventKept.replace('%1$s', result.kept).replace('%2$s', result.cleared), error: false};
            });
        }
    },
    pickSpreadsheet(id){
        this.OpenMenu = '';
        if(id === this.SpreadsheetID && this.ActiveColumn){
            return;
        }
        var self = this;
        this.loadTabs(id, function(tabs){ self.openTab(id, Object.keys(tabs)[0]); });
    },
    // Asks Google for the newest list, after a spreadsheet was shared. The page stays, so nothing is lost.
    refreshSpreadsheets(){
        var self = this;
        this.Refreshing = true;
        this.Notice     = {text: this.Text.refreshing, error: false};
        this.post({ action: 'wpgsi_spreadsheetList', nonce: frontEnd.nonce }).then(function(response){
            self.Refreshing = false;
            if(! response[0]){
                self.Notice = {text: String(response[1]), error: true};
                return;
            }
            self.GoogleSpreadsheets = Object.assign({}, response[1]);
            self.Notice = {text: self.Text.refreshed.replace('%s', Object.keys(self.GoogleSpreadsheets).length), error: false};
        }).catch(function(){
            self.Refreshing = false;
            self.Notice     = {text: self.Text.requestFailed, error: true};
        });
    },
    // Tabs of a spreadsheet. In a big account they are null in the list and loaded when the spreadsheet is chosen.
    loadTabs(id, done){
        var self = this, spreadsheet = this.GoogleSpreadsheets[id];
        if(spreadsheet[1]){
            done(spreadsheet[1]);
            return;
        }
        var request = ++this.Request;
        this.Loading = true;
        this.Notice  = {text: this.Text.loadingTabs, error: false};
        this.post({ action: 'wpgsi_worksheetList', SpreadsheetID: id, nonce: frontEnd.nonce }).then(function(response){
            if(response[0]){
                Vue.set(spreadsheet, 1, Object.assign({}, response[1]));
            }
            if(request !== self.Request){
                return;
            }
            self.Loading = false;
            self.Notice  = {text: response[0] ? '' : String(response[1]), error: ! response[0]};
            if(response[0]){
                done(spreadsheet[1]);
            }
        }).catch(function(){
            if(request === self.Request){
                self.Loading = false;
                self.Notice  = {text: self.Text.requestFailed, error: true};
            }
        });
    },
    pickTab(id){
        if(id !== String(this.WorksheetID)){
            this.openTab(this.SpreadsheetID, id);
        }
    },
    openTab(spreadsheetID, worksheetID){
        if(worksheetID === undefined){
            this.Notice = {text: this.Text.noTabs, error: true};
            return;
        }
        this.saveDraft();
        this.SpreadsheetID = spreadsheetID;
        this.Spreadsheet   = this.GoogleSpreadsheets[spreadsheetID][0];
        this.WorksheetID   = String(worksheetID);
        this.Worksheet     = this.GoogleSpreadsheets[spreadsheetID][1][worksheetID];
        this.WorksheetColumnsTitle = {};
        this.ActiveColumn  = '';
        this.loadDraft();
        this.loadTitles();
    },
    reloadTitles(){
        // The tab may have been renamed in Google since this integration was saved
        var tabs = this.GoogleSpreadsheets[this.SpreadsheetID] ? this.GoogleSpreadsheets[this.SpreadsheetID][1] || {} : {};
        if(tabs[this.WorksheetID] && tabs[this.WorksheetID] !== this.Worksheet){
            this.Worksheet = tabs[this.WorksheetID];
        }
        this.loadTitles();
    },
    // Reads row 1 of the tab. An answer that arrives after another tab was opened is ignored.
    loadTitles(){
        var self = this, request = ++this.Request;
        this.Loading = true;
        this.Notice  = {text: '', error: false};
        this.post({
            action: 'wpgsi_WorksheetColumnsTitle',
            Worksheet: this.Worksheet,
            WorksheetID: this.WorksheetID,
            SpreadsheetID: this.SpreadsheetID,
            nonce: frontEnd.nonce
        }).then(function(response){
            if(request !== self.Request){
                return;
            }
            self.Loading = false;
            if(! response[0]){
                self.Notice = {text: self.Text.titlesFailed, error: true};
                return;
            }
            var titles = Object.assign({}, response[1]);
            if(JSON.stringify(titles) !== JSON.stringify(self.WorksheetColumnsTitle)){
                // Cells, formats and the key follow their column when it moved in Google
                if(Object.keys(self.WorksheetColumnsTitle).length){
                    var moves = WpgsiFormCore.columnMoves(self.WorksheetColumnsTitle, titles);
                    self.Relations         = WpgsiFormCore.moveColumns(self.Relations, moves);
                    self.Options.formats   = WpgsiFormCore.moveColumns(self.Options.formats, moves);
                    self.Options.upsertKey = moves[self.Options.upsertKey] || '';
                    self.ActiveColumn      = moves[self.ActiveColumn] || '';
                    self.Carets            = {};
                }
                self.WorksheetColumnsTitle = titles;
            }
            if(! (self.ActiveColumn in titles)){
                self.ActiveColumn = Object.keys(titles)[0] || '';
            }
        }).catch(function(){
            if(request === self.Request){
                self.Loading = false;
                self.Notice  = {text: self.Text.requestFailed, error: true};
            }
        });
    },
    post(data){
        return fetch(frontEnd.ajaxUrl, {
            method: 'post',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
            body: new URLSearchParams(data).toString()
        }).then(function(response){
            return response.json();
        });
    },

    // ----------------------------------------------------------------
    // Cells
    // ----------------------------------------------------------------
    selectCell(letter){
        this.ActiveColumn = letter;
        this.Panel = 'fields';
    },
    focusCell(letter){
        var cell = document.getElementById('wpgsiCell_' + letter);
        if(cell){
            cell.focus();
        }
    },
    // Step to the column on the left (-1) or right (1)
    moveCell(step){
        var letters = Object.keys(this.WorksheetColumnsTitle);
        var next    = letters[letters.indexOf(this.ActiveColumn) + step];
        if(next){
            this.ActiveColumn = next;
        }
        this.$nextTick(function(){ this.focusCell(this.ActiveColumn); });
    },
    // Keyboard on a cell, like in a sheet: arrows move, Delete clears, typing goes to the value bar
    cellKey(event, letter){
        this.ActiveColumn = letter;
        if(event.key === 'ArrowRight' || event.key === 'ArrowLeft'){
            event.preventDefault();
            this.moveCell(event.key === 'ArrowRight' ? 1 : -1);
        } else if(event.key === 'Delete' || event.key === 'Backspace'){
            event.preventDefault();
            this.setRelation(letter, '');
        } else if(event.key === 'Enter' || event.key === 'F2'){
            event.preventDefault();
            this.focusBar(this.relation(letter).length);
        } else if(event.key.length === 1 && event.key !== ' ' && ! event.ctrlKey && ! event.metaKey && ! event.altKey){
            event.preventDefault();
            this.setRelation(letter, this.relation(letter) + event.key);
            this.focusBar(this.relation(letter).length);
        }
    },
    focusBar(position){
        this.$nextTick(function(){
            var bar = document.getElementById('wpgsiBar');
            if(bar){
                bar.focus();
                bar.setSelectionRange(position, position);
            }
        });
    },
    // Remember where the cursor was in the value bar, so a field is inserted there
    rememberCaret(event){
        this.Carets[this.ActiveColumn] = [event.target.selectionStart, event.target.selectionEnd];
    },
    insertField(field){
        var letter = this.ActiveColumn;
        var text   = this.relation(letter);
        var caret  = this.Carets[letter] || [text.length, text.length];
        var result = WpgsiFormCore.insertToken(text, '{{' + field + '}}', Math.min(caret[0], text.length), Math.min(caret[1], text.length));
        this.setRelation(letter, result.text);
        this.Carets[letter] = [result.caret, result.caret];
    },
    dragField(event, field){
        this.Dragged = field;
        event.dataTransfer.effectAllowed = 'copy';
        event.dataTransfer.setData('text/plain', '{{' + field + '}}');
    },
    // A dropped field goes to the end of the cell
    dropField(event, letter){
        if(this.Dragged && this.ready){
            this.ActiveColumn = letter;
            delete this.Carets[letter];
            this.insertField(this.Dragged);
        }
        this.Dragged = '';
    },
    // Format of one field in the cell: {{field}} or {{field|format}}
    setFieldFormat(part, format){
        this.changePlaceholder(part, '{{' + part.field + (format ? '|' + format : '') + '}}');
    },
    removeField(part){
        this.changePlaceholder(part, '');
    },
    changePlaceholder(part, replacement){
        this.setRelation(this.ActiveColumn, WpgsiFormCore.replacePlaceholder(this.relation(this.ActiveColumn), part.index, replacement));
        delete this.Carets[this.ActiveColumn];
    },
    matchColumns(){
        var titles = {};
        this.Columns.forEach(function(column){ titles[column.letter] = column.title; });
        var found = WpgsiFormCore.matchColumns(titles, this.Fields, this.Relations);
        var count = Object.keys(found).length;
        for(var letter in found){
            this.setRelation(letter, found[letter]);
        }
        // After the watcher of Relations, which clears the notice
        this.$nextTick(function(){
            this.Notice = {text: count ? this.Text.matched.replace('%s', count) : this.Text.matchedNone, error: false};
        });
    },

    // ----------------------------------------------------------------
    // Options (Professional)
    // ----------------------------------------------------------------
    setFormat(letter, format){
        if(format){
            Vue.set(this.Options.formats, letter, format);
        } else {
            Vue.delete(this.Options.formats, letter);
        }
    },
    toggleKey(){
        this.Options.upsertKey = this.Options.upsertKey === this.ActiveColumn ? '' : this.ActiveColumn;
    },
    addCondition(){
        this.Options.conditions.push({field: '', operator: 'equals', value: ''});
    },
    removeCondition(index){
        this.Options.conditions.splice(index, 1);
    },

    // ----------------------------------------------------------------
    // Save and test
    // ----------------------------------------------------------------
    submitForm(event){
        var problem = '', focus = '';
        if(! this.DataSourceID){
            problem = this.Text.needEvent;
            focus   = 'wpgsiEventButton';
        } else if(! this.SpreadsheetID || ! this.Worksheet){
            problem = this.Text.needSpreadsheet;
            focus   = 'wpgsiSheetButton';
        } else if(! this.IntegrationTitle.trim()){
            problem = this.Text.needTitle;
            focus   = 'wpgsiTitle';
        } else if(this.Loading || ! this.Columns.length){
            problem = this.Text.needTitles;
        } else if(! this.Filled){
            problem = this.Text.needRow;
            focus   = 'wpgsiCell_' + this.ActiveColumn;
        } else if(this.Options.conditions.some(function(condition){ return ! condition.field; })){
            // Without a field the condition is dropped, and every event would be sent
            problem    = this.Text.needCondition;
            this.Panel = 'rules';
        } else if(this.Options.routing === 'field' && ! this.Options.routingField){
            problem    = this.Text.needRouting;
            focus      = 'wpgsiRoutingField';
            this.Panel = 'rules';
        }
        if(problem){
            event.preventDefault();
            this.Notice = {text: problem, error: true};
            this.$nextTick(function(){
                if(focus && document.getElementById(focus)){
                    document.getElementById(focus).focus();
                }
            });
            return;
        }
        this.Leaving = true;
    },
    // Sends sample data through the saved integration, same as "Send test row" in the list
    sendTestRow(){
        var self = this;
        this.Sending = true;
        this.Notice  = {text: this.Text.sending, error: false};
        this.post({
            action: 'wpgsi_sendTestRow',
            integrationID: frontEnd.IntegrationID,
            wpgsi_nonce: frontEnd.testNonce
        }).then(function(response){
            self.Sending = false;
            self.Notice  = {text: String(response[1]), error: ! response[0]};
        }).catch(function(){
            self.Sending = false;
            self.Notice  = {text: self.Text.requestFailed, error: true};
        });
    }
};

if(document.getElementById("vuejs-app-div") && typeof frontEnd !== 'undefined' && (frontEnd.CurrentPage === "new" || frontEnd.CurrentPage === "edit")){
    var wpgsiIsEdit = frontEnd.CurrentPage === "edit";
    var wpgsiTitles = Object.assign({}, wpgsiIsEdit ? frontEnd.WorksheetColumnsTitle : {});
    var app = new Vue({
        el: '#vuejs-app-div',
        components: { 'wpgsi-picker': wpgsiPicker },
        data: {
            // Saved with the integration
            IntegrationTitle: wpgsiIsEdit ? frontEnd.IntegrationTitle : "",
            DataSource: wpgsiIsEdit ? frontEnd.DataSource : "",
            DataSourceID: wpgsiIsEdit ? frontEnd.DataSourceID : "",
            Worksheet: wpgsiIsEdit ? frontEnd.Worksheet : "",
            WorksheetID: wpgsiIsEdit ? String(frontEnd.WorksheetID) : "",
            Spreadsheet: wpgsiIsEdit ? frontEnd.Spreadsheet : "",
            SpreadsheetID: wpgsiIsEdit ? frontEnd.SpreadsheetID : "",
            WorksheetColumnsTitle: wpgsiTitles,
            Relations: Object.assign({}, wpgsiIsEdit ? frontEnd.Relations : {}),
            Options: wpgsiOptionsData(),
            // Lists
            DataSourceTitles: wpgsiJson(frontEnd.DataSourceTitles),
            DataSourceFields: wpgsiJson(frontEnd.DataSourceFields),
            GoogleSpreadsheets: wpgsiJson(frontEnd.GoogleSpreadsheets),
            FormatLabels: wpgsiJson(frontEnd.FormatLabels),
            FieldFormats: !! frontEnd.FieldFormats,
            Text: wpgsiJson(frontEnd.Text),
            // State of the page
            ActiveColumn: Object.keys(wpgsiTitles)[0] || '',
            Panel: 'fields',
            OpenMenu: '',
            FieldQuery: '',
            Loading: false,
            Refreshing: false,
            Sending: false,
            Dirty: false,
            Notice: {text: '', error: false}
        },
        computed: wpgsiFormComputed,
        methods: wpgsiFormMethods,
        watch: {
            IntegrationTitle: 'changed',
            DataSourceID: 'changed',
            SpreadsheetID: 'changed',
            Worksheet: 'changed',
            WorksheetColumnsTitle: 'changed',
            Relations: { handler: 'changed', deep: true },
            Options: { handler: 'changed', deep: true }
        },
        created: function(){
            // Not shown on the page, so not reactive
            this.Drafts  = {};
            this.Carets  = {};
            this.Dragged = '';
            this.Request = 0;
            this.Leaving = false;
        },
        mounted: function(){
            var self = this;
            // Edit page of a big account: the other tabs of the saved spreadsheet
            if(this.GoogleSpreadsheets[this.SpreadsheetID]){
                this.loadTabs(this.SpreadsheetID, function(){});
            }
            // Opened from the first steps with an event: it is chosen already, and nothing is unsaved yet
            if(! wpgsiIsEdit && frontEnd.StartEvent && this.DataSourceTitles[frontEnd.StartEvent]){
                this.pickEvent(frontEnd.StartEvent);
                this.$nextTick(function(){ self.Dirty = false; });
            }
            var wait = document.getElementById('wpgsiFormWait');
            if(wait){
                wait.parentNode.removeChild(wait);
            }
            // The editor ends at the bottom of the window, also with notices above it (wpgsi-admin.css)
            function fit(){
                var top = self.$el.getBoundingClientRect().top + window.pageYOffset;
                self.$el.style.setProperty('--wpgsi-top', Math.round(top + 24) + 'px');
            }
            fit();
            window.addEventListener('load', fit);
            window.addEventListener('resize', fit);
            // Leaving with unsaved changes: the browser asks first
            window.addEventListener('beforeunload', function(event){
                if(self.Dirty && ! self.Leaving){
                    event.preventDefault();
                    event.returnValue = '';
                }
            });
            document.addEventListener('click', function(){ self.OpenMenu = ''; });
            document.addEventListener('keydown', function(event){
                if(event.key === 'Escape'){
                    self.OpenMenu = '';
                }
            });
        }
    });
}
// Please Don't Copy My Code ; World is BIG bro ; thank you;
