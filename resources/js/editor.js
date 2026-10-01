import domReady from '@wordpress/dom-ready';
import { addFilter } from '@wordpress/hooks';

// Wymuszenie trybu edycji dla nowych bloków ACF (domyślna wartość atrybutu)
addFilter(
  'blocks.registerBlockType',
  'interdecorb2b/force-acf-edit-mode-default',
  (settings, name) => {
    if (name && name.startsWith('acf/')) {
      if (settings.attributes && settings.attributes.mode) {
        settings.attributes.mode.default = 'edit';
      }
    }
    return settings;
  }
);

// Wymuszenie trybu edycji dla już zapisanych bloków ACF (nadpisanie mode: 'preview' z HTML)
addFilter(
  'blocks.getBlockAttributes',
  'interdecorb2b/force-acf-edit-mode',
  (attributes, blockType) => {
    if (blockType.name && blockType.name.startsWith('acf/')) {
      return { ...attributes, mode: 'edit' };
    }
    return attributes;
  }
);

domReady(() => {
  //
});


