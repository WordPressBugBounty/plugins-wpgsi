// Sheet table logic used by the [wpgsi] front-end table: search, sort and pagination.
// Pure functions, no DOM: works in the browser (window.WpgsiTableCore) and in Node tests (module.exports).
(function(root, factory){
    if(typeof module === 'object' && module.exports){
        module.exports = factory();
    } else {
        root.WpgsiTableCore = factory();
    }
})(typeof self !== 'undefined' ? self : this, function(){

    var entities = { '&amp;': '&', '&lt;': '<', '&gt;': '>', '&quot;': '"', '&#039;': "'", '&#39;': "'", '&nbsp;': ' ' };

    // Cell values are HTML-entity encoded by the server; compare on the readable text
    function text(value){
        if(value === null || value === undefined){
            return '';
        }
        return String(value).replace(/&(amp|lt|gt|quot|nbsp|#039|#39);/g, function(match){
            return entities[match];
        });
    }

    // Number when the cell looks like one: "1,250.50", "$ 30", "15%"
    function toNumber(value){
        var clean = text(value).replace(/[\s,$€£¥%]/g, '');
        return /^-?\d+(\.\d+)?$/.test(clean) ? parseFloat(clean) : null;
    }

    // Rows containing the query in any cell. Each row appears once.
    function filterRows(rows, query){
        var q = text(query).trim().toLowerCase();
        if(! q){
            return rows.slice();
        }
        return rows.filter(function(row){
            return row.some(function(cell){
                return text(cell).toLowerCase().indexOf(q) !== -1;
            });
        });
    }

    // Numbers compare as numbers, everything else as text (natural order, case-insensitive)
    function compareValues(a, b){
        var na = toNumber(a), nb = toNumber(b);
        if(na !== null && nb !== null){
            return na - nb;
        }
        var ta = text(a), tb = text(b);
        if(ta === tb){
            return 0;
        }
        if(ta === ''){
            return 1;   // empty cells last
        }
        if(tb === ''){
            return -1;
        }
        return ta.localeCompare(tb, undefined, { numeric: true, sensitivity: 'base' });
    }

    // Stable sort on one column. direction: 'asc' | 'desc'
    function sortRows(rows, column, direction){
        if(column === null || column === undefined || column < 0){
            return rows.slice();
        }
        var sign = direction === 'desc' ? -1 : 1;
        return rows
            .map(function(row, index){ return { row: row, index: index }; })
            .sort(function(x, y){
                // Empty cells stay at the bottom in both directions
                var emptyX = text(x.row[column]) === '', emptyY = text(y.row[column]) === '';
                if(emptyX !== emptyY){
                    return emptyX ? 1 : -1;
                }
                var result = compareValues(x.row[column], y.row[column]);
                return result !== 0 ? sign * result : x.index - y.index;
            })
            .map(function(item){ return item.row; });
    }

    // One page of rows plus numbers for the "Showing x to y of z" text
    function paginate(rows, page, perPage){
        perPage   = Math.max(1, parseInt(perPage, 10) || 10);
        var total = rows.length;
        var pages = Math.max(1, Math.ceil(total / perPage));
        page      = Math.min(Math.max(1, parseInt(page, 10) || 1), pages);
        var start = (page - 1) * perPage;
        return {
            rows:  rows.slice(start, start + perPage),
            page:  page,
            pages: pages,
            from:  total ? start + 1 : 0,
            to:    Math.min(start + perPage, total),
            total: total
        };
    }

    return {
        text: text,
        toNumber: toNumber,
        filterRows: filterRows,
        compareValues: compareValues,
        sortRows: sortRows,
        paginate: paginate
    };
});
