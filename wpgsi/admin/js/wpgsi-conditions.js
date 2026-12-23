// Conditions of the automatic update (admin/partials/wpgsi-sync.php): groups joined by "or", conditions in a group by "and".
// Data and texts: Wpgsi_Sync::condition_form(). What a condition means: Wpgsi_Rules::check_sync_conditions().
(function(){
	'use strict';

	var NEEDS_TEXT = {'cell:': 'cell', 'meta:': 'meta', 'text:': 'value'};
	var NO_RIGHT   = ['empty', 'not_empty'];
	var DATES      = ['before', 'after', 'same_day'];

	// Rules that make sense for what is looked at; everything else (cells, custom fields) can hold anything, so it has all rules
	var WORDS     = ['equals', 'not_equals', 'one_of', 'contains', 'not_contains', 'empty', 'not_empty'];
	var NAMES     = ['equals', 'not_equals', 'one_of'];
	var NUMBERS   = ['equals', 'not_equals', 'greater', 'less', 'empty', 'not_empty'];
	var RULES_FOR = {
		'item:post_title': WORDS, 'item:post_excerpt': WORDS, 'item:sku': WORDS,
		'item:post_status': NAMES, 'item:post_author': NAMES, 'item:stock_status': NAMES, 'site:weekday': NAMES, 'tax': WORDS,
		'item:post_date': DATES, 'item:post_modified': DATES, 'site:date': DATES, 'site:time': ['before', 'after'],
		'item:thumbnail': ['empty', 'not_empty'],
		'item:price': NUMBERS, 'item:regular_price': NUMBERS, 'item:sale_price': NUMBERS, 'item:stock_quantity': NUMBERS
	};

	function rulesFor(choice, all){
		return RULES_FOR[choice] || RULES_FOR[String(choice).split(':')[0]] || all;
	}

	// {type, key} of the form's choice ("cell:") and its text ("H1"); null when something is missing
	function side(choice, text, titles){
		if(! choice){
			return null;
		}
		if(NEEDS_TEXT[choice]){
			text = String(text || '').trim();
			if(! text || (choice === 'cell:' && ! /^\$?[A-Za-z]{1,3}\$?[1-9][0-9]{0,6}$/.test(text))){
				return null;
			}
			return {type: choice.slice(0, -1), key: text};
		}
		var at     = choice.indexOf(':');
		var result = {type: choice.slice(0, at), key: choice.slice(at + 1)};
		if(result.type === 'column'){
			result.title = (titles && titles[result.key]) || '';
		}
		return result;
	}

	// The other way: [choice, text] of a saved side
	function choice(saved){
		if(! saved){
			return ['', ''];
		}
		return NEEDS_TEXT[saved.type + ':'] ? [saved.type + ':', saved.key] : [saved.type + ':' + saved.key, ''];
	}

	// A saved column is found by its title when it was moved in the sheet. A column that is gone must be chosen again
	function currentColumn(saved, titles){
		if(! saved || saved.type !== 'column' || ! saved.title || titles[saved.key] === saved.title){
			return saved;
		}
		var found = Object.keys(titles).filter(function(letter){ return titles[letter] === saved.title; });
		return found.length === 1 ? {type: 'column', key: found[0], title: saved.title} : null;
	}

	// Form rows => what is saved. Conditions that are not complete are listed in "bad" as [group, condition]
	function toSaved(groups, titles){
		var bad = [], saved = [];
		groups.forEach(function(group, g){
			var list = [];
			group.forEach(function(row, c){
				var one = {left: side(row.left, row.leftText, titles), operator: row.operator};
				if(NO_RIGHT.indexOf(row.operator) < 0){
					one.right = side(row.right, row.rightText, titles);
				}
				if(! one.left || one.right === null){
					bad.push([g, c]);
				}
				list.push(one);
			});
			if(list.length){
				saved.push(list);
			}
		});
		return {groups: saved, bad: bad};
	}

	function fromSaved(groups, titles){
		return (groups || []).map(function(group){
			return group.map(function(one){
				var left = choice(currentColumn(one.left, titles)), right = one.right ? choice(currentColumn(one.right, titles)) : ['text:', ''];
				return {left: left[0], leftText: left[1], operator: one.operator, right: right[0] || 'text:', rightText: right[1]};
			});
		});
	}

	// One side in words. labels: "type:key" => name; text: see Wpgsi_Sync::condition_form()
	function sideWords(saved, labels, text){
		var name = labels[saved.type + ':' + saved.key] || saved.key;
		switch(saved.type){
			case 'text':   return '“' + saved.key + '”';
			case 'column': return saved.title || name;
			case 'cell':   return text.cellWords.replace('%s', saved.key.replace(/\$/g, '').toUpperCase());
			case 'meta':   return text.metaWords.replace('%s', function(){ return saved.key; });
			case 'item':
			case 'tax':    return text.siteWords.replace('%s', function(){ return name; });
		}
		return name;
	}

	// All conditions as one sentence, so everybody can check what was built
	function sentence(groups, mode, labels, rules, text){
		var words = groups.map(function(group){
			return group.map(function(one){
				return sideWords(one.left, labels, text) + ' ' + rules[one.operator] + (one.right ? ' ' + sideWords(one.right, labels, text) : '');
			}).join(' ' + text.and + ' ');
		}).join(', ' + text.or + ' ');
		return words ? (mode === 'skip' ? text.skipWords : text.onlyWords).replace('%s', function(){ return words; }) : '';
	}

	if(typeof module !== 'undefined' && module.exports){
		module.exports = {side: side, choice: choice, toSaved: toSaved, fromSaved: fromSaved, sentence: sentence, rulesFor: rulesFor};
		return;
	}

	var root = document.getElementById('wpgsiConditions');
	if(! root){
		return;
	}
	var data   = JSON.parse(root.getAttribute('data-form'));
	var text   = data.text;
	var titles = data.titles;
	var field  = document.getElementById('wpgsiConditionsField');
	var extra  = document.getElementById('wpgsiConditionsExtra');
	var test   = document.getElementById('wpgsiConditionsTest');
	var result = document.getElementById('wpgsiConditionsResult');
	var words  = document.getElementById('wpgsiConditionsWords');
	var modes  = Array.prototype.slice.call(field.form.querySelectorAll('[name="sync[mode]"]'));
	var labels = {};
	var groups = fromSaved(data.groups, titles);
	var marked = false;

	data.choices.forEach(function(group){
		Object.keys(group.items).forEach(function(key){ labels[key] = group.items[key]; });
	});

	// all = every changed row updates the site | only | skip
	function mode(){
		return modes.filter(function(radio){ return radio.checked; })[0].value;
	}

	function el(tag, options, children){
		var node = document.createElement(tag);
		Object.keys(options || {}).forEach(function(name){
			if(name === 'text'){
				node.textContent = options.text;
			} else if(name.slice(0, 2) === 'on'){
				node.addEventListener(name.slice(2), options[name]);
			} else {
				node.setAttribute(name, options[name]);
			}
		});
		(children || []).forEach(function(child){ node.appendChild(child); });
		return node;
	}

	function picker(value, label, first, change){
		var select = el('select', {'aria-label': label}, [el('option', {value: first[0], text: first[1]})]);
		var known  = value === first[0];
		data.choices.forEach(function(group){
			var box = el('optgroup', {label: group.label});
			Object.keys(group.items).forEach(function(key){
				known = known || key === value;
				// "B · Title" is the sheet, "Site · Title" is the site
				box.appendChild(el('option', {value: key, text: (/^(item|tax|meta):/.test(key) ? text.site + ' · ' : '') + group.items[key]}));
			});
			select.appendChild(box);
		});
		// For example the categories of a plugin that is switched off now
		if(! known){
			select.appendChild(el('option', {value: value, text: value.replace(/^\w+:/, '') + ' ?'}));
		}
		select.value = value;
		select.addEventListener('change', function(){ change(select.value); });
		return select;
	}

	function input(row, name, placeholder, label, list){
		var box = el('input', {type: 'text', placeholder: placeholder, 'aria-label': label, value: row[name] || ''});
		if(list){
			box.setAttribute('list', list);
		}
		box.addEventListener('input', function(){ row[name] = box.value; save(); });
		// Enter must not save the whole form by accident
		box.addEventListener('keydown', function(event){ if(event.key === 'Enter'){ event.preventDefault(); } });
		return box;
	}

	function conditionRow(row, g, c, bad){
		var leftKind = NEEDS_TEXT[row.left], rightKind = NEEDS_TEXT[row.right];
		var parts    = [picker(row.left, text.left, ['', text.choose], function(value){
			row.left  = value;
			var rules = rulesFor(value, Object.keys(data.rules));
			row.operator = rules.indexOf(row.operator) < 0 ? rules[0] : row.operator;
			draw(g, c, 0);
		})];
		if(leftKind){
			parts.push(input(row, 'leftText', text[leftKind], text[leftKind]));
		}
		var rule = el('select', {'aria-label': text.rule});
		var fit  = rulesFor(row.left, Object.keys(data.rules));
		(fit.indexOf(row.operator) < 0 ? fit.concat(row.operator) : fit).forEach(function(key){ rule.appendChild(el('option', {value: key, text: data.rules[key]})); });
		rule.value = row.operator;
		rule.addEventListener('change', function(){ row.operator = rule.value; draw(g, c, leftKind ? 2 : 1); });
		parts.push(rule);
		if(NO_RIGHT.indexOf(row.operator) < 0){
			parts.push(picker(row.right, text.right, ['text:', text.typed], function(value){ row.right = value; draw(g, c, leftKind ? 3 : 2); }));
			if(rightKind){
				var typed = row.right === 'text:', hints = typed ? data.hints[row.left] : null, list = 'wpgsiHints' + g + '-' + c, place = text[rightKind];
				if(typed && DATES.indexOf(row.operator) >= 0){
					place = row.left === 'site:time' ? '09:00' : text.date;
				} else if(typed && row.operator === 'one_of'){
					place = text.list;
				}
				parts.push(input(row, 'rightText', place, text[rightKind], hints ? list : ''));
				if(hints){
					parts.push(el('datalist', {id: list}, hints.map(function(hint){ return el('option', {value: hint}); })));
				}
			}
		}
		parts.push(el('button', {type: 'button', 'class': 'button-link wpgsi-remove', 'aria-label': text.remove, title: text.remove, onclick: function(){
			groups[g].splice(c, 1);
			groups = groups.filter(function(group){ return group.length; });
			// Without conditions every row is used
			if(! groups.length){
				modes[0].checked = true;
				modes[0].focus();
			}
			draw();
			if(groups.length){
				root.querySelector('.wpgsi-condition-add').focus();
			}
		}}, [el('span', {'class': 'dashicons dashicons-no-alt', 'aria-hidden': 'true'})]));
		if(bad){
			parts.push(el('p', {'class': 'wpgsi-condition-bad', role: 'alert', text: text.incomplete}));
		}
		return el('div', {'class': 'wpgsi-condition' + (bad ? ' is-bad' : '')}, parts);
	}

	function add(group){
		group.push({left: '', leftText: '', operator: 'equals', right: 'text:', rightText: ''});
	}

	function save(){
		var saved = toSaved(mode() === 'all' ? [] : groups, titles);
		field.value = JSON.stringify(saved.groups);
		words.textContent  = saved.bad.length ? '' : sentence(saved.groups, mode(), labels, data.rules, text);
		result.textContent = '';
		return saved.bad;
	}

	// Draws everything again; g, c, control: where the keyboard was
	function draw(g, c, control){
		var bad = save();
		root.textContent = '';
		root.hidden = extra.hidden = (mode() === 'all');
		if(root.hidden){
			return;
		}
		groups.forEach(function(group, at){
			if(at){
				root.appendChild(el('p', {'class': 'wpgsi-condition-or', text: text.or}));
			}
			var box = el('div', {'class': 'wpgsi-condition-group'});
			group.forEach(function(row, index){
				if(index){
					box.appendChild(el('p', {'class': 'wpgsi-condition-and', text: text.and}));
				}
				box.appendChild(conditionRow(row, at, index, marked && bad.some(function(one){ return one[0] === at && one[1] === index; })));
			});
			box.appendChild(el('button', {type: 'button', 'class': 'button wpgsi-condition-add', text: text.add, onclick: function(){ add(group); draw(at, group.length - 1, 0); }}));
			root.appendChild(box);
		});
		root.appendChild(el('button', {type: 'button', 'class': 'button', text: text.addOr, onclick: function(){
			groups.push([]);
			add(groups[groups.length - 1]);
			draw(groups.length - 1, 0, 0);
		}}));
		if(g !== undefined){
			var controls = root.querySelectorAll('.wpgsi-condition-group')[g].querySelectorAll('.wpgsi-condition')[c].querySelectorAll('select, input');
			var next     = controls[control + 1];
			// A text field that just appeared comes first
			(next && next.tagName === 'INPUT' && ! next.value ? next : controls[control]).focus();
		}
	}

	// Shows what is missing and goes there
	function complete(){
		marked = true;
		draw();
		var first = root.querySelector('.is-bad');
		if(first){
			first.scrollIntoView({block: 'center'});
			first.querySelector('select').focus();
		}
		return ! first;
	}

	modes.forEach(function(radio){
		radio.addEventListener('change', function(){
			if(mode() === 'all'){
				draw();
				return;
			}
			if(! groups.length){
				marked = false;
				groups.push([]);
				add(groups[0]);
				draw(0, 0, 0);
				return;
			}
			draw();
		});
	});

	field.form.addEventListener('submit', function(event){
		if(! complete()){
			event.preventDefault();
		}
	});

	test.addEventListener('click', function(){
		if(! complete()){
			return;
		}
		var body = new FormData(), asked = field.value, asking = mode();
		body.append('action', 'wpgsi_test_conditions');
		body.append('id', data.id);
		body.append('_wpnonce', field.form.querySelector('[name="_wpnonce"]').value);
		body.append('conditions', asked);
		body.append('mode', mode());
		test.disabled      = true;
		result.textContent = text.testing;
		fetch(data.ajax, {method: 'POST', credentials: 'same-origin', body: body}).then(function(response){ return response.json(); }).then(function(answer){
			// The conditions were changed in the meantime
			if(asked !== field.value || asking !== mode()){
				return;
			}
			result.textContent = '';
			result.appendChild(el('p', {'class': answer[0] ? '' : 'wpgsi-condition-bad', text: answer[1]}));
			if(answer[2] && answer[2].length){
				result.appendChild(el('table', {'class': 'widefat striped'}, [el('tbody', {}, answer[2].map(function(row){
					return el('tr', {}, [
						el('td', {text: text.row + ' ' + row.number}),
						el('td', {text: row.label}),
						el('td', {'class': row.fits ? 'wpgsi-fits' : 'wpgsi-held', text: row.fits ? '✓ ' + text.used : '– ' + text.skipped})
					]);
				}))]));
			}
		}).catch(function(){
			result.textContent = text.failed;
		}).then(function(){
			test.disabled = false;
		});
	});

	// A form that was reset or restored by the browser may have another choice than the conditions
	draw();
})();
