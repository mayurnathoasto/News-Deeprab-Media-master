/**
 * Shared TinyMCE formatting options (Client CR #06 multiple fonts, #07 text colour).
 * Spread into each tinymce.init({...}) call:  ...(window.IQ_EDITOR_FORMATTING || {})
 *
 * Keep EDITOR_GOOGLE_FONTS in sync with the font <link> in the web app's
 * src/pages/_document.js so the published article renders in the chosen font.
 */
(function () {
    var EDITOR_GOOGLE_FONTS =
        'https://fonts.googleapis.com/css2' +
        '?family=Noto+Sans+Devanagari:wght@400;700' +
        '&family=Noto+Serif+Devanagari:wght@400;700' +
        '&family=Mukta:wght@400;700' +
        '&family=Hind:wght@400;700' +
        '&family=Roboto:wght@400;700' +
        '&family=Merriweather:wght@400;700' +
        '&family=Poppins:wght@400;700' +
        '&display=swap';

    var COLOR_MAP = [
        '000000', 'Black',
        '434343', 'Dark Gray',
        '7F7F7F', 'Gray',
        'FFFFFF', 'White',
        'AF2C2C', 'IQ Red',
        'E03E2D', 'Red',
        'E67E23', 'Orange',
        'F1C40F', 'Yellow',
        '2DC26B', 'Green',
        '169179', 'Teal',
        '3598DB', 'Blue',
        '1A2E51', 'Navy',
        '843FA1', 'Purple',
        'B96AD9', 'Light Purple',
        'ECF0F1', 'Light Gray',
        'FBEEB8', 'Light Yellow'
    ];

    window.IQ_EDITOR_FORMATTING = {
        // "Format" menu exposes Fonts, Font sizes, Text colour and Background colour.
        menubar: 'edit view insert format table tools',
        font_family_formats:
            'Default (Site font)=inherit;' +
            'Noto Sans Devanagari (Hindi)=Noto Sans Devanagari,sans-serif;' +
            'Noto Serif Devanagari (Hindi)=Noto Serif Devanagari,serif;' +
            'Mukta (Hindi)=Mukta,sans-serif;' +
            'Hind (Hindi)=Hind,sans-serif;' +
            'Arial=arial,helvetica,sans-serif;' +
            'Roboto=Roboto,sans-serif;' +
            'Poppins=Poppins,sans-serif;' +
            'Merriweather=Merriweather,serif;' +
            'Georgia=georgia,palatino,serif;' +
            'Times New Roman=times new roman,times,serif;' +
            'Verdana=verdana,geneva,sans-serif;' +
            'Tahoma=tahoma,arial,helvetica,sans-serif;' +
            'Courier New=courier new,courier,monospace',
        font_size_formats: '12px 14px 16px 18px 20px 24px 28px 32px 36px 48px',
        color_map: COLOR_MAP,
        color_cols: 8,
        custom_colors: true,
        content_css: EDITOR_GOOGLE_FONTS,
        toolbar:
            'undo redo | blocks fontfamily fontsize | bold italic underline strikethrough | ' +
            'forecolor backcolor | alignleft aligncenter alignright alignjustify | ' +
            'bullist numlist outdent indent | removeformat | link image media'
    };
})();
