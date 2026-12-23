// "Google Sheet Table" block. Plain JavaScript, no build step. The front end is rendered by PHP (the [wpgsi] shortcode).
(function(blocks, element, components, blockEditor, i18n){
    var el                = element.createElement;
    var __                = i18n.__;
    var SelectControl     = components.SelectControl;
    var TextControl       = components.TextControl;
    var PanelBody         = components.PanelBody;
    var Placeholder       = components.Placeholder;
    var InspectorControls = blockEditor.InspectorControls;
    var data              = window.wpgsiBlock || { shows: [], isPro: '' };

    function showOptions(){
        return [{ value: 0, label: __('Select a sheet table…', 'wpgsi') }].concat(data.shows.map(function(show){
            return { value: show.value, label: show.label };
        }));
    }

    function titleOf(id){
        var found = data.shows.filter(function(show){ return show.value === id; })[0];
        return found ? found.label : '#' + id;
    }

    blocks.registerBlockType('wpgsi/sheet-table', {
        title: __('Google Sheet Table', 'wpgsi'),
        description: __('Shows a synced Google Sheet as a table.', 'wpgsi'),
        icon: 'media-spreadsheet',
        category: 'widgets',
        attributes: {
            id:      { type: 'number', default: 0 },
            layout:  { type: 'string', default: 'table' },
            columns: { type: 'string', default: '' },
            filter:  { type: 'string', default: '' }
        },
        edit: function(props){
            var attributes = props.attributes;
            var select = el(SelectControl, {
                label: __('Sheet table', 'wpgsi'),
                value: attributes.id,
                options: showOptions(),
                onChange: function(value){ props.setAttributes({ id: parseInt(value, 10) || 0 }); }
            });
            var settings = [ select ];
            if(data.isPro){
                settings.push(
                    el(SelectControl, {
                        label: __('Layout', 'wpgsi'),
                        value: attributes.layout,
                        options: [
                            { value: 'table', label: __('Table', 'wpgsi') },
                            { value: 'cards', label: __('Cards', 'wpgsi') },
                            { value: 'list',  label: __('List', 'wpgsi') }
                        ],
                        onChange: function(value){ props.setAttributes({ layout: value }); }
                    }),
                    el(TextControl, {
                        label: __('Columns', 'wpgsi'),
                        help: __('Optional. Letters or titles, like A,C,D or Name,Price', 'wpgsi'),
                        value: attributes.columns,
                        onChange: function(value){ props.setAttributes({ columns: value }); }
                    }),
                    el(TextControl, {
                        label: __('Filter', 'wpgsi'),
                        help: __('Optional. Like Status=Active;Price>10 (= != > < >= <= ~)', 'wpgsi'),
                        value: attributes.filter,
                        onChange: function(value){ props.setAttributes({ filter: value }); }
                    })
                );
            }
            return el('div', { className: props.className },
                el(InspectorControls, {}, el(PanelBody, { title: __('Sheet table', 'wpgsi') }, settings)),
                el(Placeholder, {
                    icon: 'media-spreadsheet',
                    label: __('Google Sheet Table', 'wpgsi'),
                    instructions: attributes.id ? titleOf(attributes.id) + ' — ' + __('shown on the page as a table.', 'wpgsi') : (data.shows.length ? '' : __('Create a sheet table first under Spreadsheet Integrations.', 'wpgsi'))
                }, attributes.id ? null : select)
            );
        },
        save: function(){
            return null;   // rendered by PHP
        }
    });
})(window.wp.blocks, window.wp.element, window.wp.components, window.wp.blockEditor, window.wp.i18n);
