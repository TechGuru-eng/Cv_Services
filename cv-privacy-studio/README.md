# HireMe Studio CV

Standalone browser application for permanently covering personal details in CV
images and exporting an individual PNG or a branded before/after comparison.

Open `index.html` locally, or upload the entire `cv-privacy-studio` folder into
your Hostinger website root. The hosted URL will be:
`https://moncvpro.hiremeguide.com/cv-privacy-studio/`

There are no PHP files, database requirements, remote fonts, analytics, APIs or
third-party scripts. Source images are read inside the browser and never sent
to a server. Refreshing or closing the page clears the working session.

Supported inputs: JPG, PNG, WebP, up to 20 MB and 24 million pixels. Export PDF
or Word CVs to images before importing. Each image is a single page; multipage
document assembly is outside this tool's scope.

Use the pen or rectangle, choose an opaque colour, and cover every sensitive
detail. Undo/redo is separate for each image. Individual exports retain source
dimensions and re-encode the canvas as PNG. Covered source pixels and original
file metadata are not carried into the export. Uncovered information remains
visible; review the preview before publishing.

The before/after mode keeps two independent editors. Upload and mask each image,
then choose horizontal or vertical layout. The comparison preserves both full
pages without cropping and includes French labels, your editable brand and link.
Existing black marks already baked into uploaded files cannot be erased.

## Editable PDF conversion

In converter.html, the default “Texte éditable + graphismes (OCR)” extracts native
PDF text or uses local French/English Tesseract OCR for image-only pages. It
reconstructs editable Word text boxes in approximate positions and keeps page
graphics as a raster background. Text regions are covered using an estimated
background colour before editable text is overlaid. Complex textures, typography,
rotated text, and OCR errors can require correction in Word. Graphics themselves
remain images, rather than separately editable vector objects. This is an
approximate reconstruction, not a lossless editable recreation of the source.

Use desktop Word for editing the floating text boxes. Layout-only export remains
available when exact visual fidelity matters more than editable text. OCR can be
slower on phones. All OCR libraries and French/English language data are bundled
locally; documents are not uploaded to an external OCR service.

Upload the updated root security-gateway.php on the existing HireMe website so
the OCR .wasm and .traineddata assets are served. The standalone app also requires
a web server (HTTP/HTTPS), rather than opening the module page through file://.

## Unpaid CV watermark tool

Open `watermark.html` through a local web server or your hosted studio URL.
It supports multipage PDFs or several JPG/PNG/WebP images, up to 20 pages and
40 MB total. PDF rendering libraries and fonts are bundled locally in vendor/;
CVs are not transmitted to an API. Direct file:// opening of this module-based
page is not supported. On the existing HireMe Hostinger installation, upload
the updated root security-gateway.php too, to serve the bundled .mjs libraries.

Adjust CV NON PAYÉ text, colour, opacity, size and repetition. Preview each page,
download one page as PNG or all pages as a flattened PDF. PDF pages preserve their
displayed dimensions and rotation but are rasterized (2400-pixel maximum edge),
so editable text, links, forms, and original metadata are not preserved. Originals
are unchanged. Watermarks discourage unpaid reuse but are not DRM.

## Word conversion fixes October 14 2026

Editable exports use current Word DrawingML text boxes and Word compatibility
mode 15. Font ascent, dark-header contrast, adjacent text fragments and horizontal
font scaling are reconstructed to prevent invisible text and overlapping lines.
Double-click text in desktop Word to edit; longer replacements may require resizing
a text box. Graphics remain a page background rather than individually editable
objects. The supplied two-page FlowCV resume was converted, edited and saved in
Microsoft Word, then exported from Word and inspected on both pages.
