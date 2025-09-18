jQuery(document).ready(function($) {
    // Submit Story
    $('#ts-form').on('submit', function(e) {
        e.preventDefault();

        let name = $('input[name="ts_name"]').val();
        let message = $('textarea[name="ts_message"]').val();

        $.ajax({
            url: ts_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'ts_submit_story',
                nonce: ts_ajax.nonce,
                name: name,
                message: message
            },
            beforeSend: function() {
                $('#ts-response').html('<p>⏳ Posting...</p>');
            },
            success: function(response) {
                if (response.success) {
                    $('#ts-response').html('<p style="color:green;">' + response.data.message + '</p>');
                    $('#ts-stories').html(response.data.html);
                    $('#ts-form')[0].reset();
                } else {
                    $('#ts-response').html('<p style="color:red;">' + response.data.message + '</p>');
                }
            }
        });
    });

    // Like Story
    $(document).on('click', '.ts-like-btn', function(e) {
        e.preventDefault();
        let button = $(this);
        let id = button.data('id');

        $.ajax({
            url: ts_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'ts_like_story',
                nonce: ts_ajax.nonce,
                id: id
            },
            success: function(response) {
                if (response.success) {
                    button.find('.ts-like-count').text(response.data.likes);
                }
            }
        });
    });
});
