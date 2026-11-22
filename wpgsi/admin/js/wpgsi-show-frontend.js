// [wpgsi] front-end table. One copy of this script runs per table, so several tables can share a page.
// Needs vue.js and wpgsi-table-core.js loaded first.
(function(){
    var script = document.currentScript;
    if(! script || typeof Vue === 'undefined' || typeof WpgsiTableCore === 'undefined'){
        return;
    }
    var elementId  = script.getAttribute('data-wpgsi');
    var element    = document.getElementById(elementId);
    var dataHolder = document.getElementById(elementId + '-data');
    if(! element || ! dataHolder){
        return;
    }
    var rows = [];
    try {
        rows = JSON.parse(dataHolder.textContent);
    } catch(e) {
        console.log('ERROR: wpgsi table data could not be read.');
        return;
    }
    if(! Array.isArray(rows) || ! rows.length){
        return;
    }
    var core    = WpgsiTableCore;
    var titles  = rows.shift() || [];
    var perPage = parseInt(script.getAttribute('data-rows'), 10) || 25;

    new Vue({
        el: element,
        data: {
            titles: titles,
            allRows: rows,
            search: '',
            sortColumn: -1,
            sortDir: 'asc',
            page: 1,
            perPage: perPage
        },
        computed: {
            visibleRows: function(){
                return core.sortRows(core.filterRows(this.allRows, this.search), this.sortColumn, this.sortDir);
            },
            pageInfo: function(){
                return core.paginate(this.visibleRows, this.page, this.perPage);
            },
            navText: function(){
                var info = this.pageInfo;
                return 'Showing <b>' + info.from + '</b> to <b>' + info.to + '</b> of <b>' + info.total + '</b> entries';
            },
            // The template keeps quotes, < > and & out of its markup (wptexturize would change them), so these live here
            isSorted: function(){
                return this.sortColumn > -1;
            },
            sortArrow: function(){
                return this.sortDir === 'asc' ? '▲' : '▼';
            }
        },
        watch: {
            search: function(){ this.page = 1; },
            perPage: function(){ this.page = 1; }
        },
        methods: {
            sortBy: function(column){
                if(this.sortColumn === column){
                    this.sortDir = this.sortDir === 'asc' ? 'desc' : 'asc';
                } else {
                    this.sortColumn = column;
                    this.sortDir = 'asc';
                }
            },
            toggleDirection: function(){
                this.sortDir = this.sortDir === 'asc' ? 'desc' : 'asc';
            },
            previous: function(){
                if(this.pageInfo.page > 1){
                    this.page = this.pageInfo.page - 1;
                }
            },
            next: function(){
                if(this.pageInfo.page < this.pageInfo.pages){
                    this.page = this.pageInfo.page + 1;
                }
            },
            cell: function(row, column){
                return (row && row[column] !== undefined && row[column] !== null) ? row[column] : '';
            },
            // List layout: the extra columns after the first, when they have a value
            showMeta: function(row, column){
                return column > 0 && this.cell(row, column) !== '';
            }
        }
    });
})();
