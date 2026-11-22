//  JS code for wpgsi: the new / edit integration form (one Vue app for both pages)

// Integration options (Professional): update existing row, conditions, formats, worksheet routing
function wpgsiOptionsData(){
    var options = {};
    try {
        options = JSON.parse(frontEnd.Options || '{}') || {};
    } catch(e) {
        options = {};
    }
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

// Options box (step 3) starts open only when something in it is already set
function wpgsiOptionsOpen(options){
    return !! (options.upsertKey || options.conditions.length || options.routing || options.conflict !== 'sheet');
}

function wpgsiFormatLabels(){
    try {
        return JSON.parse(frontEnd.FormatLabels || '{}') || {};
    } catch(e) {
        return {};
    }
}

// Methods of the integration form: options, "+ Field", event and sheet selection
var wpgsiFormMethods = {
    addCondition(){
        this.Options.conditions.push({field: '', operator: 'equals', value: ''});
    },
    removeCondition(index){
        this.Options.conditions.splice(index, 1);
    },
    setFormat(column, format){
        if(format){
            Vue.set(this.Options.formats, column, format);
        } else {
            Vue.delete(this.Options.formats, column);
        }
    },
    // Remember where the cursor was in a column value, so "+ Field" inserts there
    rememberCaret(column, event){
        Vue.set(this.Carets, column, [event.target.selectionStart, event.target.selectionEnd]);
    },
    // "+ Field": put {{field}} at the cursor (or at the end), with a space around it when needed
    insertField(column, event){
        var field = event.target.value;
        event.target.value = '';
        if(! field){
            return;
        }
        var current = this.Relations[column] ? String(this.Relations[column]) : '';
        var caret   = this.Carets[column] || [current.length, current.length];
        var start   = Math.min(caret[0], current.length);
        var end     = Math.min(caret[1], current.length);
        var before  = current.slice(0, start);
        var after   = current.slice(end);
        var token   = '{{' + field + '}}';
        if(before && ! /\s$/.test(before)){
            token = ' ' + token;
        }
        if(after && ! /^\s/.test(after)){
            token = token + ' ';
        }
        Vue.set(this.Relations, column, before + token + after);
        var position = (before + token).length;
        Vue.set(this.Carets, column, [position, position]);
        this.$nextTick(function(){
            var input = document.getElementById('Relation_' + column);
            if(input){
                input.focus();
                input.setSelectionRange(position, position);
            }
        });
    },
    // Format menu on a preview chip: rewrites that one placeholder to {{field}} or {{field|format}}
    setFieldFormat(column, placeholderIndex, field, format){
        var relation = String(this.Relations[column] || '');
        var index    = 0;
        var updated  = relation.replace(/\{\{([^{}]+)\}\}/g, function(match){
            return (index++ === placeholderIndex) ? '{{' + field + (format ? '|' + format : '') + '}}' : match;
        });
        Vue.set(this.Relations, column, updated);
    },
    DataSourceFunc(event){
        // A different event has different fields, so the column values start again
        this.Relations = {};
        if(typeof this.DataSourceTitles[this.DataSourceID] !== 'undefined'){
            this.DataSource = this.DataSourceTitles[this.DataSourceID];
        }
    },
    SpreadsheetAndWorksheetChange(event){
        var self = this;
        this.Relations = {};
        this.WorksheetColumnsTitle = {};
        // Columns changed, so column based options start again
        this.Options.upsertKey = '';
        this.Options.formats = {};

        if(! this.SpreadsheetWorksheet){
            this.ok = false;
            return;
        }
        var TmpData = atob(this.SpreadsheetWorksheet).split(',');
        this.Spreadsheet   = this.GoogleSpreadsheets[TmpData[0]][0];
        this.SpreadsheetID = TmpData[0];
        this.Worksheet     = this.GoogleSpreadsheets[TmpData[0]][1][TmpData[1]];
        this.WorksheetID   = TmpData[1];

        if(! (this.Worksheet && this.WorksheetID && this.SpreadsheetID)){
            console.log("error :  DataSource || RemotePlatform  is Empty !");
            return;
        }
        this.DisplayIcon = true;
        var requestData = {
            action: "wpgsi_WorksheetColumnsTitle",
            Worksheet: this.Worksheet,
            WorksheetID: this.WorksheetID,
            SpreadsheetID: this.SpreadsheetID,
            nonce: frontEnd.nonce
        };
        fetch(frontEnd.ajaxUrl, {
            method: "post",
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: new URLSearchParams(requestData).toString(),
        }).then(function(response){
            return response.json();
        }).then(function(response){
            self.DisplayIcon = false;
            if(response[0]){
                self.WorksheetColumnsTitle = response[1];
                self.ok = true;
            }else{
                self.ok = false;
                alert("Remove hidden space or character from google worksheet name! or rename it.\n Also, Reload this Page.");
            }
        }).catch(function(){
            self.DisplayIcon = false;
        });
    },
    // Fills the spreadsheet & worksheet select from the Google list
    wpgsiDisplaySheets(){
        for(var TmpSpreadsheet in this.GoogleSpreadsheets){
            for(var TmpWorksheet in this.GoogleSpreadsheets[TmpSpreadsheet][1]){
                Vue.set(this.DisplaySheets, btoa([TmpSpreadsheet, TmpWorksheet]), this.GoogleSpreadsheets[TmpSpreadsheet][0] + " ⯈ " + this.GoogleSpreadsheets[TmpSpreadsheet][1][TmpWorksheet]);
            }
        }
    }
};

// Reads one placeholder the way Wpgsi_Rules::parse_placeholder() does: "displayName|upper" => {field, formats}
function wpgsiParsePlaceholder(inner, fields, formatLabels){
    if(Object.prototype.hasOwnProperty.call(fields, inner)){
        return {field: inner, formats: []};
    }
    var parts = inner.split('|').map(function(part){ return part.trim(); });
    var field = parts.shift();
    if(! field || ! parts.length){
        return null;
    }
    for(var i = 0; i < parts.length; i++){
        if(! Object.prototype.hasOwnProperty.call(formatLabels, parts[i])){
            return null;
        }
    }
    return {field: field, formats: parts};
}

var wpgsiFormComputed = {
    // What one row will look like: text stays, each {{field}} or {{field|format}} becomes a chip
    RowPreview(){
        var fields  = this.DataSourceFields[this.DataSourceID] || {};
        var formats = this.Options.formats || {};
        var labels  = this.FormatLabels;
        var preview = [];
        for(var column in this.WorksheetColumnsTitle){
            var relation = this.Relations[column];
            if(Array.isArray(relation)){
                relation = relation.join(', ');
            }
            relation = String(relation || '');
            var parts = [], last = 0, index = 0, match;
            var pattern = /\{\{([^{}]+)\}\}/g;
            while((match = pattern.exec(relation)) !== null){
                var parsed = wpgsiParsePlaceholder(match[1], fields, labels);
                if(parsed){
                    if(match.index > last){
                        parts.push({type: 'text', text: relation.slice(last, match.index)});
                    }
                    parts.push({type: 'field', index: index, field: parsed.field, label: fields[parsed.field] || parsed.field, format: parsed.formats.join('|'), chain: parsed.formats.length > 1});
                    last = match.index + match[0].length;
                }
                index++;
            }
            if(last < relation.length){
                parts.push({type: 'text', text: relation.slice(last)});
            }
            parts = parts.filter(function(part){ return part.type === 'field' || part.text.trim() !== ''; });
            preview.push({column: column, parts: parts, cellFormat: formats[column] ? (labels[formats[column]] || formats[column]) : ''});
        }
        return preview;
    }
};

if(document.getElementById("vuejs-app-div") && (frontEnd.CurrentPage === "new" || frontEnd.CurrentPage === "edit")){
    var wpgsiIsEdit  = frontEnd.CurrentPage === "edit";
    var wpgsiOptions = wpgsiOptionsData();
    var app = new Vue({
        el: '#vuejs-app-div',
        data: {
            ok: wpgsiIsEdit,
            DisplayIcon: false,
            IntegrationTitle: wpgsiIsEdit ? frontEnd.IntegrationTitle : "",
            DataSource: wpgsiIsEdit ? frontEnd.DataSource : "",
            DataSourceID: wpgsiIsEdit ? frontEnd.DataSourceID : "",
            DataSourceTitles: JSON.parse(frontEnd.DataSourceTitles),
            DataSourceFields: JSON.parse(frontEnd.DataSourceFields),
            Worksheet: wpgsiIsEdit ? frontEnd.Worksheet : "",
            WorksheetID: wpgsiIsEdit ? frontEnd.WorksheetID : "",
            Spreadsheet: wpgsiIsEdit ? frontEnd.Spreadsheet : "",
            SpreadsheetID: wpgsiIsEdit ? frontEnd.SpreadsheetID : "",
            SpreadsheetWorksheet: "",
            GoogleSpreadsheets: JSON.parse(frontEnd.GoogleSpreadsheets),
            WorksheetColumnsTitle: (wpgsiIsEdit && frontEnd.WorksheetColumnsTitle) ? frontEnd.WorksheetColumnsTitle : {},
            DisplaySheets: {},
            Relations: (wpgsiIsEdit && frontEnd.Relations) ? frontEnd.Relations : {},
            Options: wpgsiOptions,
            OptionsOpen: wpgsiOptionsOpen(wpgsiOptions),
            FormatLabels: wpgsiFormatLabels(),
            Carets: {}
        },
        computed: wpgsiFormComputed,
        methods: wpgsiFormMethods,
        mounted: function(){
            if(wpgsiIsEdit && frontEnd.SpreadsheetID && frontEnd.WorksheetID){
                this.SpreadsheetWorksheet = btoa([frontEnd.SpreadsheetID, frontEnd.WorksheetID]);
            }
            this.wpgsiDisplaySheets();
        }
    });
}
// Please Don't Copy My Code ; World is BIG bro ; thank you;
