/* global tinymce */

// https://stackoverflow.com/a/18413530
(function ($, w) {
  $(w).on('load', () => (w._loaded = true));
  window.onWindowLoadSafe = (cb) => {
    if (w._loaded) {
      return cb.call();
    } else {
      return $(w).on('load', () => cb.call());
    }
  };
}(jQuery, window));

(function ($, plugin, mainkey, context) {
  const app = {
    init: function () {
      $("[data-meta-type='title_before']").each(function () {
        $(this).insertBefore('#titlewrap').show();
      });

      $("[data-meta-type='title_link']").each(function () {
        $(this).insertAfter('#titlewrap').show();
      });

      $("[data-meta-type='title_after']").each(function () {
        $(this).insertAfter('#titlewrap').show();
      });

      $("[data-meta-type='postbox_legacy']").each(function () {
        $(this).parents('div.postbox').appendTo('#titlediv');
      });

      // Waits till `post.js` binds!
      window.onWindowLoadSafe(() => app.afterLoad());
    },

    afterLoad: function () {
      if ($("[data-meta-type='title_after']").length) {
        $('#title').off('keydown.editor-focus');

        // Copy from `post.js`
        // This code is meant to allow tabbing from Title to Post content.
        $("[data-meta-type='title_after']").on('keydown.editor-focus', function (event) {
          let editor;
          const $textarea = $('#content');

          if (event.keyCode === 9 && !event.ctrlKey && !event.altKey && !event.shiftKey) {
            editor = typeof tinymce !== 'undefined' && tinymce.get('content');

            if (editor && !editor.isHidden()) {
              editor.trigger('focus');
            } else if ($textarea.length) {
              $textarea.trigger('focus');
            } else {
              return;
            }

            event.preventDefault();
          }
        });
      }
    }
  };

  $(function () {
    $(document).trigger('gEditorial:Module:Loaded', [
      mainkey,
      context,
      app,
      app.init()
    ]);
  });
}(jQuery, gEditorial, 'meta', 'post'));
