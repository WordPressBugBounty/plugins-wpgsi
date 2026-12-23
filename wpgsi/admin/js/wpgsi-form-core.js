// Logic of the sheet editor (new / edit integration): placeholders, formats, conditions, example rows, column matching.
// Pure functions, no DOM: works in the browser (window.WpgsiFormCore) and in Node tests (module.exports).
// Formats, conditions and placeholders mirror Wpgsi_Rules (PHP); change both together.
(function(root, factory){
    if(typeof module === 'object' && module.exports){
        module.exports = factory();
    } else {
        root.WpgsiFormCore = factory();
    }
})(typeof self !== 'undefined' ? self : this, function(){

    var EXAMPLES = 3;
    // Custom fields are named like "User Meta  nickname" by Wpgsi_Admin
    var META     = /^(.*?)\s*\bMeta\s\s+(.+)$/i;

    function has(object, key){
        return Object.prototype.hasOwnProperty.call(object || {}, key);
    }

    // ------------------------------------------------------------------
    // Text
    // ------------------------------------------------------------------

    // Column titles come with quotes encoded (&#39; &#34;), see wpgsi_columnTitle()
    function decodeTitle(title){
        return String(title === null || title === undefined ? '' : title)
            .replace(/&#0?39;/g, "'").replace(/&#0?34;|&quot;/g, '"').replace(/&lt;/g, '<').replace(/&gt;/g, '>').replace(/&amp;/g, '&');
    }

    // Names of fields as they are shown: "User Meta  first_name" => "User meta: first name", "Items tax_status" => "Items tax status"
    function fieldLabel(label){
        var tidy = function(text){ return text.replace(/[_\s]+/g, ' ').trim(); };
        var meta = META.exec(decodeTitle(label));
        return meta ? tidy(meta[1]) + ' meta: ' + tidy(meta[2]) : tidy(decodeTitle(label));
    }

    // Saved relations are text; very old ones can be a list
    function relationText(relation){
        if(Array.isArray(relation)){
            return relation.join(', ');
        }
        return relation === null || relation === undefined ? '' : String(relation);
    }

    // ------------------------------------------------------------------
    // Placeholders: {{field}} and {{field|format}}
    // ------------------------------------------------------------------

    // "displayName|upper" => {field, formats}; null when it is not a known field or format. An exact field name always wins.
    function parsePlaceholder(inner, fields, formatLabels){
        if(has(fields, inner)){
            return {field: inner, formats: []};
        }
        var parts = inner.split('|').map(function(part){ return part.trim(); });
        var field = parts.shift();
        if(! field || ! parts.length){
            return null;
        }
        for(var i = 0; i < parts.length; i++){
            if(! has(formatLabels, parts[i])){
                return null;
            }
        }
        return {field: field, formats: parts};
    }

    // One cell as a list of texts and fields. "index" counts every placeholder, also unknown ones (used by replacePlaceholder).
    function cellParts(relation, fields, formatLabels){
        var text = relationText(relation), parts = [], last = 0, index = 0, match;
        var pattern = /\{\{([^{}]+)\}\}/g;
        while((match = pattern.exec(text)) !== null){
            var parsed = parsePlaceholder(match[1], fields, formatLabels);
            if(parsed){
                if(match.index > last){
                    parts.push({type: 'text', text: text.slice(last, match.index)});
                }
                parts.push({
                    type: 'field',
                    index: index,
                    field: parsed.field,
                    label: fieldLabel(fields[parsed.field] || parsed.field),
                    known: has(fields, parsed.field),
                    format: parsed.formats.join('|'),
                    chain: parsed.formats.length > 1
                });
                last = match.index + match[0].length;
            }
            index++;
        }
        if(last < text.length){
            parts.push({type: 'text', text: text.slice(last)});
        }
        return parts.filter(function(part){ return part.type === 'field' || part.text.trim() !== ''; });
    }

    // Changes the placeholder number "index" to "replacement" ('' removes it)
    function replacePlaceholder(relation, index, replacement){
        var count = 0;
        var text  = relationText(relation).replace(/\{\{([^{}]+)\}\}/g, function(match){
            return (count++ === index) ? replacement : match;
        });
        return replacement === '' ? text.replace(/\s{2,}/g, ' ').trim() : text;
    }

    // Puts a token at start..end of the text, with a space around it when needed. Returns {text, caret}.
    function insertToken(relation, token, start, end){
        var text   = relationText(relation);
        var before = text.slice(0, start);
        var after  = text.slice(end);
        if(before && ! /\s$/.test(before)){
            token = ' ' + token;
        }
        if(after && ! /^\s/.test(after)){
            token = token + ' ';
        }
        return {text: before + token + after, caret: (before + token).length};
    }

    // ------------------------------------------------------------------
    // Formats (Wpgsi_Rules::format_value)
    // ------------------------------------------------------------------

    function toNumber(value){
        var clean = String(value).replace(/[^0-9.\-]/g, '');
        return /^-?(\d+\.?\d*|\.\d+)$/.test(clean) ? clean : '';
    }

    function formatDate(value, format){
        var date = /^\s*(\d{4})-(\d\d)-(\d\d)(?:[T ](\d\d):(\d\d))?/.exec(value);
        if(! date){
            return value;
        }
        if(format === 'date_dmy'){
            return date[3] + '/' + date[2] + '/' + date[1];
        }
        if(format === 'date_mdy'){
            return date[2] + '/' + date[3] + '/' + date[1];
        }
        var ymd = date[1] + '-' + date[2] + '-' + date[3];
        return format === 'datetime' ? ymd + ' ' + (date[4] || '00') + ':' + (date[5] || '00') : ymd;
    }

    function formatValue(value, format){
        value = String(value);
        var number;
        switch(format){
            case 'upper':
                return value.toUpperCase();
            case 'lower':
                return value.toLowerCase();
            case 'title':
                return value.toLowerCase().replace(/(^|[^\p{L}\p{N}'’])(\p{L})/gu, function(match, before, letter){ return before + letter.toUpperCase(); });
            case 'trim':
                return value.replace(/\s+/g, ' ').trim();
            case 'number':
                number = toNumber(value);
                return number === '' ? value : number;
            case 'money':
                number = toNumber(value);
                return number === '' ? value : parseFloat(number).toFixed(2);
            case 'date_ymd':
            case 'date_dmy':
            case 'date_mdy':
            case 'datetime':
                return formatDate(value, format);
        }
        return value;
    }

    // One cell of the row (Wpgsi_Rules::build_row). fieldFormats FALSE (free version) sends the plain value.
    function buildCell(relation, data, format, formatLabels, fieldFormats){
        var text = relationText(relation).replace(/\{\{([^{}]+)\}\}/g, function(match, inner){
            var parsed = parsePlaceholder(inner, data, formatLabels);
            if(! parsed || ! has(data, parsed.field)){
                return match;
            }
            return fieldFormats ? parsed.formats.reduce(formatValue, data[parsed.field]) : data[parsed.field];
        });
        return format ? formatValue(text, format) : text;
    }

    // ------------------------------------------------------------------
    // Conditions (Wpgsi_Rules::check_conditions)
    // ------------------------------------------------------------------

    function compare(value, operator, expected){
        value    = String(value).trim();
        expected = String(expected === null || expected === undefined ? '' : expected).trim();
        var a = value.toLowerCase(), b = expected.toLowerCase();
        switch(operator){
            case 'equals':
                return a === b;
            case 'not_equals':
                return a !== b;
            case 'contains':
                return b === '' || a.indexOf(b) !== -1;
            case 'not_contains':
                return b !== '' && a.indexOf(b) === -1;
            case 'empty':
                return value === '';
            case 'not_empty':
                return value !== '';
        }
        var left = toNumber(value), right = toNumber(expected);
        if(left === '' || right === ''){
            return false;
        }
        return operator === 'greater' ? parseFloat(left) > parseFloat(right) : (operator === 'less' ? parseFloat(left) < parseFloat(right) : false);
    }

    // Conditions without a field are dropped when saving, so they don't count here either
    function activeConditions(options){
        return ((options && options.conditions) || []).filter(function(condition){ return !! condition.field; });
    }

    function checkConditions(data, options){
        var conditions = activeConditions(options);
        if(! conditions.length){
            return true;
        }
        var test = function(condition){
            return compare(has(data, condition.field) ? data[condition.field] : '', condition.operator, condition.value);
        };
        return options.match === 'any' ? conditions.some(test) : conditions.every(test);
    }

    // ------------------------------------------------------------------
    // Example rows
    // ------------------------------------------------------------------

    // "billing_first_name" / "userEmail" / "Order ID" => ["billing", "first", "name"] ...
    function words(text){
        return decodeTitle(text).replace(/\be[\s-]mail\b/gi, 'email').replace(/([a-z0-9])([A-Z])/g, '$1 $2').toLowerCase().split(/[^\p{L}\p{N}]+/u).filter(Boolean);
    }

    function any(list, wanted){
        return wanted.some(function(word){ return list.indexOf(word) !== -1; });
    }

    // Labels that say too little (or the wrong thing) word by word, mostly of the Professional sources
    var SAMPLES = {
        'donation type': ['single', 'renewal', 'single'],
        'form title': ['Help the school', 'Clean water', 'Help the school'],
        'campaign': ['Spring campaign', 'Clean water', 'Spring campaign'],
        'title (mr., ms.)': ['Ms.', 'Mr.', 'Ms.'],
        'anonymous': ['no', 'no', 'yes'],
        'payment mode': ['live', 'live', 'live'],
        'account status': ['approved', 'awaiting_admin_review', 'approved'],
        'previous account status': ['awaiting_admin_review', 'awaiting_email_confirmation', 'awaiting_admin_review'],
        'course title': ['Baking for beginners', 'Spanish A1', 'Drawing'],
        'lesson title': ['The first loaf', 'Numbers', 'Light and shadow'],
        'quiz title': ['Flour and yeast', 'Test 1', 'Final test'],
        'instructor': ['Lena Brandt', 'Marco Diaz', 'Lena Brandt'],
        'result': ['pass', 'fail', 'pass'],
        'earned marks': ['8', '4', '9'],
        'total marks': ['10', '10', '10'],
        'percentage': ['80', '40', '90'],
        'questions': ['10', '10', '10'],
        'answered questions': ['10', '9', '10'],
        'booking type': ['appointment', 'appointment', 'event'],
        'service / event name': ['Haircut', 'Massage', 'Yoga class'],
        'booking status': ['approved', 'pending', 'approved'],
        'number of people': ['1', '2', '1'],
        'employee': ['Lena Brandt', 'Marco Diaz', 'Lena Brandt'],
        'location': ['Main street', 'Station', 'Main street'],
        'coupon': ['SPRING10', '', ''],
        'discount code': ['SPRING10', '', ''],
        'membership level': ['Gold', 'Silver', 'Gold'],
        'membership status': ['active', 'active', 'cancelled'],
        'billing period': ['1 Month', '1 Year', '1 Month'],
        'initial payment': ['25', '0', '25'],
        'order code': ['A1B2C3D4E5', 'F6G7H8J9K0', 'L1M2N3P4Q5'],
        'payment gateway': ['stripe', 'paypal', 'stripe'],
        'payment type': ['Card', 'PayPal', 'Card'],
        'billing street': ['12 Lake Road', 'Hauptstrasse 5', '8 Orchard Road']
    };
    // Labels of moments: date and time
    var MOMENTS = ['start', 'end', 'started', 'finished', 'booked at'];

    // A made-up value that looks right for the field. n is the example number: 0, 1 or 2.
    function sampleValue(field, label, n){
        var name = decodeTitle(label).trim().toLowerCase();
        var w    = words(field).concat(words(label));
        var last = w[w.length - 1];
        var year = new Date().getFullYear();
        var days = ['01-12', '01-13', '01-15'], times = ['09:14', '11:32', '16:05'];
        if(has(SAMPLES, name)){
            return SAMPLES[name][n];
        }
        if(MOMENTS.indexOf(name) !== -1){
            return year + '-' + days[n] + ' ' + times[n];
        }
        if(any(w, ['password', 'pass'])){
            return '******';
        }
        if(any(w, ['email', 'mail'])){
            return ['amira@example.com', 'jonas@example.com', 'mei@example.com'][n];
        }
        if(any(w, ['url', 'link', 'website', 'permalink'])){
            return 'https://example.com/' + (n + 1);
        }
        if(any(w, ['phone', 'tel', 'mobile'])){
            return '555-010' + (n + 1);
        }
        if(any(w, ['ip'])){
            return '203.0.113.' + (n + 5);
        }
        if(last === 'id' && ! any(w, ['class'])){
            return String(1042 + n);
        }
        if(any(w, ['currency'])){
            return 'USD';
        }
        if(any(w, ['class'])){
            return any(w, ['id']) ? '0' : 'standard';
        }
        if(any(w, ['virtual', 'featured', 'downloadable', 'backorders', 'manage', 'individually'])){
            return 'no';
        }
        if(any(w, ['year'])){
            return String(year);
        }
        if(any(w, ['month'])){
            return '01';
        }
        if(last === 'time' && ! any(words(label), ['date'])){
            return times[n];
        }
        if(any(w, ['date', 'registered', 'created', 'modified'])){
            return year + '-' + days[n] + (last === 'time' || any(w, ['created', 'modified', 'registration', 'registered']) ? ' ' + times[n] : '');
        }
        if(any(w, ['first', 'firstname'])){
            return ['Amira', 'Jonas', 'Mei'][n];
        }
        if(any(w, ['last', 'lastname', 'surname'])){
            return ['Rahman', 'Weber', 'Tan'][n];
        }
        if(any(w, ['product', 'item', 'items', 'sku']) && any(w, ['name', 'title']) || field === 'items'){
            return ['Blue shirt', 'Coffee mug', 'Notebook'][n];
        }
        if(any(w, ['sku'])){
            return ['SHIRT-01', 'MUG-02', 'NOTE-03'][n];
        }
        if(any(w, ['payment', 'shipping']) && any(w, ['method'])){
            return any(w, ['payment']) ? ['Card', 'PayPal', 'Card'][n] : ['Flat rate', 'Free shipping', 'Flat rate'][n];
        }
        if(last === 'username' || /\buser name$/.test(words(label).join(' '))){
            return ['amira', 'jonas', 'mei'][n];
        }
        if(any(w, ['company'])){
            return ['Blue River Ltd', 'Weber GmbH', 'Tan & Co'][n];
        }
        if(any(w, ['address'])){
            return last === '2' ? ['Flat 4', '', 'Unit 7'][n] : ['12 Lake Road', 'Hauptstrasse 5', '8 Orchard Road'][n];
        }
        if(any(w, ['postcode', 'postal', 'zip'])){
            return ['1207', '10115', '238801'][n];
        }
        if(any(w, ['state', 'province'])){
            return ['Dhaka', 'Berlin', 'Central'][n];
        }
        if(any(w, ['title']) && any(w, ['post', 'page', 'comment'])){
            return ['Our new shop', 'Summer sale', 'Opening hours'][n];
        }
        if(any(w, ['content', 'excerpt', 'description', 'message', 'note', 'comment']) && ! any(w, ['id', 'ids', 'count', 'status', 'date', 'type'])){
            return ['Thank you very much!', 'Please call me back.', 'See you soon.'][n];
        }
        if(any(w, ['role'])){
            return ['customer', 'subscriber', 'editor'][n];
        }
        if(any(w, ['name', 'nickname', 'author']) && ! any(w, ['event', 'site', 'form', 'file'])){
            return ['Amira Rahman', 'Jonas Weber', 'Mei Tan'][n];
        }
        if(any(w, ['status'])){
            if(any(w, ['stock'])){
                return ['instock', 'instock', 'outofstock'][n];
            }
            if(any(w, ['tax'])){
                return 'taxable';
            }
            if(any(w, ['post', 'page'])){
                return ['publish', 'draft', 'publish'][n];
            }
            return ['completed', 'processing', 'completed'][n];
        }
        if(any(w, ['city'])){
            return ['Dhaka', 'Berlin', 'Singapore'][n];
        }
        if(any(w, ['country'])){
            return ['BD', 'DE', 'SG'][n];
        }
        if(any(w, ['total', 'subtotal', 'price', 'amount', 'cost', 'tax', 'fee', 'discount'])){
            return ['48.5', '120', '19.9'][n];
        }
        if(any(w, ['quantity', 'qty', 'count', 'stock'])){
            return ['2', '1', '3'][n];
        }
        if(any(w, ['id', 'ids'])){
            return String(1042 + n);
        }
        return 'Example ' + (n + 1);
    }

    // Changes a value so one condition passes (or fails)
    function valueFor(condition, value, pass){
        var expected = String(condition.value === null || condition.value === undefined ? '' : condition.value).trim();
        if(compare(value, condition.operator, expected) === pass){
            return value;
        }
        switch(condition.operator){
            case 'equals':
            case 'contains':
                return pass ? expected : 'other';
            case 'not_equals':
            case 'not_contains':
                return pass ? 'other' : expected;
            case 'empty':
                return pass ? '' : 'Example';
            case 'not_empty':
                return pass ? 'Example' : '';
        }
        var number = toNumber(expected);
        if(number === ''){
            return value;
        }
        var up = (condition.operator === 'greater') === pass;
        return String(parseFloat(number) + (up ? 1 : -1));
    }

    // Example events: the first two fit the conditions, the last one does not (only when there are conditions).
    // "sent" is always what checkConditions really says about the row.
    function exampleEvents(fields, options){
        var conditions = activeConditions(options), events = [];
        for(var n = 0; n < EXAMPLES; n++){
            var data = {};
            for(var field in fields){
                data[field] = sampleValue(field, fields[field], n);
            }
            conditions.forEach(function(condition){
                if(has(data, condition.field)){
                    data[condition.field] = valueFor(condition, data[condition.field], n < EXAMPLES - 1);
                }
            });
            events.push({data: data, sent: checkConditions(data, options)});
        }
        return events;
    }

    // ------------------------------------------------------------------
    // "Match columns for me"
    // ------------------------------------------------------------------

    var NOISE    = ['the', 'your', 'user', 'billing', 'wp', 'wordpress', 'wpgsi', 'form', 'submitted', 'customer', 'title', 'of'];
    var SYNONYMS = { telephone: 'phone', tel: 'phone', mobile: 'phone', mail: 'email', amount: 'total', joined: 'registration', registered: 'registration', qty: 'quantity', notes: 'note', surname: 'last', town: 'city' };
    var FULLNAME = ['name', 'full name', 'customer', 'customer name', 'user', 'client', 'buyer'];

    function plain(text){
        return words(text).map(function(word){ return has(SYNONYMS, word) ? SYNONYMS[word] : word; });
    }

    // Higher is better, 0 is no match. The title's words must all be in the field; one extra word is allowed.
    function matchScore(titleWords, name){
        var nameWords = plain(name);
        if(! titleWords.length || ! nameWords.length){
            return 0;
        }
        if(titleWords.join(' ') === nameWords.join(' ')){
            return 100;
        }
        if(! titleWords.every(function(word){ return nameWords.indexOf(word) !== -1; })){
            return 0;
        }
        var extra = nameWords.filter(function(word){ return titleWords.indexOf(word) === -1; });
        var real  = extra.filter(function(word){ return NOISE.indexOf(word) === -1; });
        return real.length > 1 ? 0 : 60 - real.length * 20 - extra.length;
    }

    function fullNameRelation(fields){
        var single = ['displayName', 'your-name', 'name', 'full_name'];
        for(var i = 0; i < single.length; i++){
            if(has(fields, single[i])){
                return '{{' + single[i] + '}}';
            }
        }
        var pairs = [['billing_first_name', 'billing_last_name'], ['firstName', 'lastName'], ['first_name', 'last_name']];
        for(var j = 0; j < pairs.length; j++){
            if(has(fields, pairs[j][0]) && has(fields, pairs[j][1])){
                return '{{' + pairs[j][0] + '}} {{' + pairs[j][1] + '}}';
            }
        }
        return '';
    }

    // Fills only empty columns whose title clearly fits a field. Passwords are never matched. Returns {column: relation} of the new ones.
    function matchColumns(titles, fields, relations){
        var found = {};
        for(var column in titles){
            var titleWords = plain(titles[column]);
            if(! titleWords.length || relationText((relations || {})[column]).trim() !== ''){
                continue;
            }
            if(FULLNAME.indexOf(titleWords.join(' ')) !== -1){
                var fullName = fullNameRelation(fields);
                if(fullName){
                    found[column] = fullName;
                    continue;
                }
            }
            var best = '', bestScore = 0;
            for(var field in fields){
                if(any(words(field).concat(words(fields[field])), ['password', 'pass'])){
                    continue;
                }
                var score = Math.max(matchScore(titleWords, field), matchScore(titleWords, fields[field]));
                if(score > bestScore){
                    best      = field;
                    bestScore = score;
                }
            }
            if(best){
                found[column] = '{{' + best + '}}';
            }
        }
        return found;
    }

    // ------------------------------------------------------------------
    // "Reload titles"
    // ------------------------------------------------------------------

    // Where each column went when the titles changed (a column was added, removed or moved in Google): {old letter: new letter}.
    // A column follows its title when that title is used once before and after; otherwise it keeps its letter, if that is still free.
    function columnMoves(before, after){
        var moves = {}, taken = {};
        var find  = function(titles, title){
            return Object.keys(titles).filter(function(letter){ return decodeTitle(titles[letter]).trim().toLowerCase() === title; });
        };
        for(var letter in before){
            var title = decodeTitle(before[letter]).trim().toLowerCase();
            if(title && find(before, title).length === 1 && find(after, title).length === 1){
                moves[letter] = find(after, title)[0];
                taken[moves[letter]] = true;
            }
        }
        for(var other in before){
            if(! has(moves, other) && has(after, other) && ! taken[other]){
                moves[other] = other;
            }
        }
        return moves;
    }

    // Applies columnMoves to a list by column letter, like relations or formats
    function moveColumns(list, moves){
        var moved = {};
        for(var letter in list){
            if(has(moves, letter)){
                moved[moves[letter]] = list[letter];
            }
        }
        return moved;
    }

    // ------------------------------------------------------------------
    // Event list
    // ------------------------------------------------------------------

    var GROUPS = [
        [/^wordpress_/, 'WordPress', /^wordpress\s+/i],
        [/^wcs-/, 'WooCommerce Subscriptions', /^woocommerce subscription\s+/i],
        [/^wc-/, 'WooCommerce', /^woocommerce\s+/i],
        [/^cf7_/, 'Contact Form 7', /^(cf7|contact form 7)\s*-\s*/i],
        [/^ninja_/, 'Ninja Forms', /^ninja\s*-\s*/i],
        [/^frm_/, 'Formidable Forms', /^formidable\s*-\s*/i],
        [/^wpforms_/, 'WPForms', /^wpforms\s*-\s*/i],
        [/^we_/, 'weForms', /^weforms\s*-\s*/i],
        [/^gravity_/, 'Gravity Forms', /^gravity\s*-\s*/i],
        [/^forminator_/, 'Forminator', /^forminator\s*-\s*/i],
        [/^fluent_/, 'Fluent Forms', /^fluent\s*-\s*/i],
        [/^elementor_/, 'Elementor', /^elementor\s*-\s*/i],
        [/^jetpack_/, 'Jetpack Forms', /^jetpack form\s*-\s*/i],
        [/^everest_/, 'Everest Forms', /^everest forms\s*-\s*/i],
        [/^mepr_/, 'MemberPress', /^memberpress\s*-\s*/i],
        [/^ld_/, 'LearnDash', /^learndash\s*-\s*/i],
        [/^edd_/, 'Easy Digital Downloads', /^easy digital downloads\s*-\s*/i],
        [/^give_/, 'GiveWP', /^givewp\s*-\s*/i],
        [/^um_/, 'Ultimate Member', /^ultimate member\s*-\s*/i],
        [/^tutor_/, 'Tutor LMS', /^tutor lms\s*-\s*/i],
        [/^amelia_/, 'Amelia', /^amelia\s*-\s*/i],
        [/^pmpro_/, 'Paid Memberships Pro', /^paid memberships pro\s*-\s*/i]
    ];

    // Two events of the same plugin (or two of custom post types)
    function sameSource(one, two){
        return [/^cpt_/].concat(GROUPS.map(function(group){ return group[0]; })).some(function(pattern){
            return pattern.test(one || '') && pattern.test(two || '');
        });
    }

    // Another event of the same plugin was chosen: what fits its fields stays. state: {Relations, formats, upsertKey, conditions, routingField}.
    // A cell with a field the new event doesn't have is cleared. A condition stays without its field, so the form asks for a new one
    // before saving: dropping it would send more rows than before. "kept" and "cleared" count the cells.
    function keepFields(state, fields, formatLabels){
        var result = {Relations: {}, formats: {}, upsertKey: '', conditions: [], routingField: '', kept: 0, cleared: 0};
        for(var letter in state.Relations){
            var text = relationText(state.Relations[letter]);
            if(text.trim() === ''){
                continue;
            }
            var fits = (text.match(/\{\{[^{}]+\}\}/g) || []).every(function(match){
                var parsed = parsePlaceholder(match.slice(2, -2), fields, formatLabels);
                return !! parsed && has(fields, parsed.field);
            });
            if(! fits){
                result.cleared++;
                continue;
            }
            result.kept++;
            result.Relations[letter] = text;
            if(has(state.formats, letter)){
                result.formats[letter] = state.formats[letter];
            }
            if(state.upsertKey === letter){
                result.upsertKey = letter;
            }
        }
        result.conditions = (state.conditions || []).map(function(condition){
            return Object.assign({}, condition, {field: has(fields, condition.field) ? condition.field : ''});
        });
        result.routingField = has(fields, state.routingField) ? state.routingField : '';
        return result;
    }

    // Field list in groups, so 90 order fields are easy to look through: [{label, items: [{id, label}]}].
    // Short lists stay one group without a heading. names: main, billing, shipping, items, dates, meta (with %s).
    function groupFields(fields, names){
        var ids = Object.keys(fields || {}), groups = {}, meta = [];
        if(ids.length <= 15){
            return ids.length ? [{label: '', items: ids.map(function(id){ return {id: id, label: fieldLabel(fields[id])}; })}] : [];
        }
        var add = function(group, item){
            (groups[group] = groups[group] || []).push(item);
        };
        ids.forEach(function(id){
            var label  = fieldLabel(fields[id]);
            var custom = META.exec(decodeTitle(fields[id]));
            if(custom){
                var name = names.meta.replace('%s', custom[1].trim());
                if(meta.indexOf(name) === -1){
                    meta.push(name);
                }
                add(name, {id: id, label: label.replace(/^.*? meta: /, '')});
            } else if(/^billing_/.test(id)){
                add(names.billing, {id: id, label: label});
            } else if(/^shipping_/.test(id)){
                add(names.shipping, {id: id, label: label});
            } else if(/^items\b/i.test(label)){
                add(names.items, {id: id, label: label});
            } else if(any(words(id), ['date', 'time', 'year', 'month', 'modified'])){
                add(names.dates, {id: id, label: label});
            } else {
                add(names.main, {id: id, label: label});
            }
        });
        return [names.main, names.billing, names.shipping, names.items, names.dates].concat(meta).filter(function(name){ return groups[name]; }).map(function(name){
            return {label: name, items: groups[name]};
        });
    }

    // Two entries with the same name get the end of their ID as a note, so they can be told apart. note: text with %s.
    function markSameNames(items, note){
        var count = {};
        items.forEach(function(item){ count[item.label] = (count[item.label] || 0) + 1; });
        return items.map(function(item){
            if(count[item.label] < 2){
                return item;
            }
            var end = note.replace('%s', String(item.value).slice(-6));
            return Object.assign({}, item, {note: item.note ? end + ' · ' + item.note : end});
        });
    }

    // Can a change in the sheet update the item of this event? (users, posts, products, orders, custom post types, database tables)
    function canSyncBack(id, name){
        return /^(wordpress_(?!.*comment)|wc-|cpt_)/.test(id || '') || /^database table\s/i.test(name || '');
    }

    // Events that are only sent with a licence: all but WordPress, WooCommerce (main fields) and Contact Form 7
    function needsLicence(id){
        return !! id && ! /^(wordpress_|wc-|cf7_)/.test(id);
    }

    // Event list for the picker: [{label: 'WooCommerce', items: [{value, label}]}]. Unknown events go to "other".
    // Custom post types and database tables can be very many, so they come last.
    function groupEvents(events, otherLabel, databaseLabel, typesLabel){
        var groups = {}, order = [];
        for(var id in events){
            var name = String(events[id]), group = otherLabel, label = name;
            if(/^database table\s/i.test(name)){
                group = databaseLabel;
                label = name.replace(/^database table\s+/i, '');
            } else if(/^cpt_/.test(id)){
                group = typesLabel || otherLabel;
                label = name.replace(/^cpt\s+/i, '');
            } else {
                for(var i = 0; i < GROUPS.length; i++){
                    if(GROUPS[i][0].test(id)){
                        group = GROUPS[i][1];
                        label = name.replace(GROUPS[i][2], '') || name;
                        break;
                    }
                }
            }
            if(! has(groups, group)){
                groups[group] = [];
                order.push(group);
            }
            groups[group].push({value: id, label: label});
        }
        var late = [typesLabel, databaseLabel];
        order = order.filter(function(group){ return late.indexOf(group) === -1; }).concat(late.filter(function(group){ return has(groups, group); }));
        return order.map(function(group){ return {label: group, items: groups[group]}; });
    }

    return {
        decodeTitle: decodeTitle,
        relationText: relationText,
        parsePlaceholder: parsePlaceholder,
        cellParts: cellParts,
        replacePlaceholder: replacePlaceholder,
        insertToken: insertToken,
        formatValue: formatValue,
        buildCell: buildCell,
        compare: compare,
        activeConditions: activeConditions,
        checkConditions: checkConditions,
        sampleValue: sampleValue,
        sameSource: sameSource,
        keepFields: keepFields,
        exampleEvents: exampleEvents,
        matchColumns: matchColumns,
        columnMoves: columnMoves,
        moveColumns: moveColumns,
        groupEvents: groupEvents,
        groupFields: groupFields,
        fieldLabel: fieldLabel,
        markSameNames: markSameNames,
        canSyncBack: canSyncBack,
        needsLicence: needsLicence
    };
});
