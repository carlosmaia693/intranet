\
    (function($){
        $(document).ready(function(){
            // Click pulse
            $(document).on('click', '.snb-item', function(){
                var $el = $(this);
                $el.css('transform', 'scale(1.02)');
                setTimeout(function(){ $el.css('transform', ''); }, 200);
            });

            // Optional hover depth effect on container
            $(document).on('mouseenter', '.snb-board', function(){
                $(this).css('box-shadow', '0 8px 20px rgba(0,0,0,0.12)');
            }).on('mouseleave', '.snb-board', function(){
                $(this).css('box-shadow', '');
            });
        });
    })(jQuery);
