jQuery(document).ready(function($){
    var frame;
    $('#wcwi_logo_upload').on('click', function(e){
        e.preventDefault();

        if(frame){
            frame.open();
            return;
        }

        frame = wp.media({
            title: 'Select or Upload Logo',
            button: { text: 'Use this logo' },
            multiple: false
        });

        frame.on('select', function(){
            var attachment = frame.state().get('selection').first().toJSON();
            $('#wcwi_logo_url').val(attachment.url);
            $('#wcwi_logo_preview').attr('src', attachment.url).show();
        });

        frame.open();
    });
});
