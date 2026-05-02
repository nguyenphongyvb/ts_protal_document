<script>
    function textarea_image_upload_handler(blobInfo, success, failure, progress) {
        var xhr, formData;
        xhr = new XMLHttpRequest();
        xhr.withCredentials = false;
        xhr.open('POST', "{{ route('admin.tinymce.uploaded.textarea') }}");

        xhr.upload.onprogress = function(e) {
            progress(e.loaded / e.total * 100);
        };

        xhr.onload = function() {
            var json;

            if (xhr.status === 403) {
                failure('HTTP Error: ' + xhr.status, {
                    remove: true
                });
                return;
            }

            if (xhr.status < 200 || xhr.status >= 300) {
                failure('HTTP Error: ' + xhr.status);
                return;
            }

            json = JSON.parse(xhr.responseText);

            if (!json || typeof json.location != 'string') {
                failure('Invalid JSON: ' + xhr.responseText);
                return;
            }

            //validation image first error
            if (json.errors && json.errors.file) {
                failure('Invalid JSON: ' + json.errors.file[0]);
                return;
            }

            success(json.location);
        };

        xhr.onerror = function() {
            failure('Image upload failed due to a XHR Transport error. Code: ' + xhr.status);
        };

        formData = new FormData();
        formData.append('image', blobInfo.blob(), blobInfo.filename());
        formData.append('_token', '{{ csrf_token() }}');
        formData.append('path', "{{ $imagesDir['original'] }}");
        xhr.send(formData);
    };
    //typing editor
    tinymce.init({
        selector: '.mytextarea',
        setup: function(editor) {
            editor.on('change', function() {
                tinymce.triggerSave();
            });
            editor.ui.registry.addMenuItem('generate', {
                text: 'Xuất content',
                onAction: function() {
                    fetch("{{ route('admin.product.edit.generatecontent', ['id' => $item->id]) }}", {
                            method: 'GET',
                            headers: {
                                'Accept': 'application/json'
                            }
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.content) {
                                editor.setContent(data.content);
                                tinymce.triggerSave();
                            }
                        })
                        .catch(error => {
                            console.error("Lỗi khi gọi API:", error);
                        });
                }
            });
        },
        menu: {
            file: {
                title: 'File',
                items: 'newdocument restoredraft | preview | print'
            },
            edit: {
                title: 'Edit',
                items: 'undo redo | cut copy paste | selectall | searchreplace'
            },
            view: {
                title: 'View',
                items: 'code | visualaid visualchars visualblocks | spellchecker | preview fullscreen'
            },
            insert: {
                title: 'Insert',
                items: 'image link media template codesample inserttable | charmap emoticons hr | pagebreak nonbreaking anchor toc | insertdatetime'
            },
            format: {
                title: 'Format',
                items: 'bold italic underline strikethrough superscript subscript codeformat | formats blockformats fontformats fontsizes align lineheight | forecolor backcolor | removeformat'
            },
            tools: {
                title: 'Tools',
                items: 'spellchecker spellcheckerlanguage | code wordcount'
            },
            table: {
                title: 'Table',
                items: 'inserttable | cell row column | tableprops deletetable'
            },
            help: {
                title: 'Help',
                items: 'help'
            },
            happy: {
                title: 'Happy',
                items: 'code'
            },
            generate: {
                title: 'Generate',
                items: 'generate'
            }
        },
        menubar: 'file edit view insert table format happy generate',
        plugins: [
            'advlist autolink link image lists charmap print preview hr anchor pagebreak',
            'searchreplace wordcount visualblocks visualchars code fullscreen insertdatetime media nonbreaking',
            'table emoticons template paste help'
        ],
        toolbar: [
            'insertfile undo redo | styleselect | bold italic | alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | link image media | fullscreen',
            'fontselect fontsizeselect | forecolor backcolor emoticons | table'
        ],
        images_upload_handler: textarea_image_upload_handler,
        fontsize_formats: "8pt 9pt 10pt 11pt 12pt 14pt 18pt 24pt 30pt 36pt 48pt 60pt 72pt 96pt",

    });
</script>
<style>
    .tox-swatches .tox-swatches__row div[data-mce-color="#E03E2D"] {
        display: none !important;
    }
</style>