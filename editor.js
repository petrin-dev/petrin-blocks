/**
 * Petrin Blocks - Gutenberg Editor Integration
 * This file provides minimal editor UI for server-rendered blocks
 */

(function() {
    const { registerBlockType } = wp.blocks;
    const { useBlockProps, InnerBlocks } = wp.blockEditor;
    const { createElement: el } = wp.element;

    // Get block data from PHP
    if (typeof petrinBlocksData === 'undefined') {
        return;
    }

    // Register each block
    petrinBlocksData.forEach(function(blockData) {
        registerBlockType(blockData.name, {
            title: blockData.title,
            icon: blockData.icon,
            category: blockData.category,
            supports: blockData.supports || {},
            attributes: {},

            edit: function(props) {
                const blockProps = useBlockProps();

                return el('div', blockProps, [
                    el('div', {
                        key: 'preview',
                        style: {
                            padding: '20px',
                            background: '#f0f0f1',
                            border: '1px dashed #ccc',
                            borderRadius: '4px',
                            textAlign: 'center'
                        }
                    }, [
                        el('strong', { key: 'title' }, blockData.title),
                        el('p', {
                            key: 'desc',
                            style: {
                                margin: '10px 0 0',
                                fontSize: '13px',
                                color: '#666'
                            }
                        }, 'This block is rendered on the front end. Save the page to see it in action.')
                    ])
                ]);
            },

            save: function() {
                // Server-rendered, no save needed
                return null;
            }
        });
    });
})();
