@if(isset($product->images))
    @if(count($product->images) > 0)
    <div class="product_detail_gallery">
        <div class="product_detail_gallery_screen" id="product_detail_gallery_screen">
            <div class="product_detail_gallery_screen_board splide__track">
                <div class="product_detail_gallery_screen_items splide__list">
                    @foreach($product->images as $index => $image)
                        <div class="product_detail_gallery_screen_item splide__slide"
                            data_src ="{{$image->image}}"
                            data_origin_src="{{str_replace('/upload/kiotviet', '/upload/kiotviet/origin' ,$image->image)}}"
                        >
                            @if($index)
                            <img
                                width="500px"
                                style="aspect-ratio : 1 / 1;"
                                loading="lazy" src="{{$image->image}}"
                                alt="display {{$product->title}} {{$index + 1}}"
                            />
                            @else
                            <img
                                width="500px"
                                style="aspect-ratio : 1 / 1;"
                                src="{{$image->image}}"
                                alt="display {{$product->title}} {{$index + 1}}"
                            />
                            @endif
                        
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
        <div class="product_detail_gallery_remote" id="product_detail_gallery_remote">
            <div class="product_detail_gallery_remote_move splide__arrows">
                <img
                    src="/assets/images/svg/chevron_left_black.svg"
                    class="product_detail_gallery_remote_left splide__arrow splide__arrow--prev"
                    alt="gallery left arrow"
                    loading="lazy"
                    />
                <img
                    src="/assets/images/svg/chevron_right_black.svg"
                    class="product_detail_gallery_remote_right splide__arrow splide__arrow--next"
                    alt="gallery right arrow"
                    loading="lazy"/>
            </div>
            <div class="product_detail_gallery_remote_board splide__track">
                <div class="product_detail_gallery_remote_items splide__list">
                    @foreach($product->images as $index => $image)
                        <div width="100px" style="aspect-ratio : 1 / 1" class="product_detail_gallery_remote_item splide__slide"
                            data_src ="{{$image->thumb}}"
                        >
                            <img width="100px" style="aspect-ratio : 1 / 1" src="{{$image->thumb}}" alt="list {{$product->title}} {{$index + 1}}" />
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
    @endif
@endif

<script>
    function loadProductScreen(){
        let imagesIntervel = setInterval(() => {
            if(document.getElementById("product_detail_gallery_screen")
                && document.getElementById("product_detail_gallery_remote")
                && document.querySelectorAll("#product_detail_gallery_screen img").length > 0
            ){
                clearInterval(imagesIntervel);
                let screen = new Splide( '#product_detail_gallery_screen', {
                    type       :    'fade',
                    heightRatio:    '1.0',
                    pagination :    false,
                    arrows     :    false,
                    swipeDistanceThreshold: '2rem',

                });
                let remote;
                if(window.innerWidth < 1200){
                    remote = new Splide( '#product_detail_gallery_remote', {
                        type        : 'loop',
                        rewind      : true,
                        perPage     :5,
                        perMove     :1,
                        isNavigation: true,
                        pagination  : false,
                        arrows      : true,
                    } );
                }else{
                    remote = new Splide( '#product_detail_gallery_remote', {
                        rewind      : true,
                        direction   : 'ttb',
                        autoHeight :   true,
                        heightRatio:  '5.0',
                        perMove     :1,
                        isNavigation: true,
                        pagination  : false,
                        arrows      : true,
                    } );
                }

                screen.sync(remote);
                screen.mount();
                remote.mount();
            }
        }, 20);
    }
    loadProductScreen();
    function showGallerry(screen_id,button_id){
        $('#'+screen_id).on('click',function(){
            let active_work;
            let gallery_translayout = $('<div class="gallery_zoom_layer" id="gallery_zoom_layer"></div>');
            let gallery_zoom_out = $('<div class="gallery_zoom_out"></div>');
            let gallerry_zoom_out_close =  $('<div class="gallerry_zoom_out_close"></div>');
            let gallerry_zoom_out_close_icon =
            $('<img src="/assets/images/svg/x_white.svg" id="gallerry_zoom_out_close" />');
            $('body').append(gallery_translayout);
            gallery_translayout.append(gallery_zoom_out);
            gallery_zoom_out.append(gallerry_zoom_out_close);
            gallerry_zoom_out_close.append(gallerry_zoom_out_close_icon);

            //screen
            let gallery_zoom_out_container = $('<div class="gallery_zoom_out_container" id="gallery_zoom_out_container"></div>');
            let gallery_zoom_out_track = $('<div class="gallery_zoom_out_track splide__track"></div>');
            let gallery_zoom_out_list = $('<div class="gallery_zoom_out_list splide__list"></div>');

            gallery_zoom_out.append(gallery_zoom_out_container);
            gallery_zoom_out_container.append(gallery_zoom_out_track);
            gallery_zoom_out_track.append(gallery_zoom_out_list);

            let images = $(this).find('.splide__slide');
            images.each(function(index){
                if($(this).hasClass('is-active')){
                    active_work = index;
                }
                let originImageSrc = $(this).attr('data_origin_src');
                let imageNode = $('<img src="'+ originImageSrc +'" />');
                let itemNode = $('<div class="gallery_zoom_out_slide splide__slide"></div>');
                itemNode.append(imageNode);
                gallery_zoom_out_list.append(itemNode);
            });

            //buttons
            let gallery_zoom_out_button_container = $('<div class="gallery_zoom_out_button_container" id="gallery_zoom_out_button_container"></div>');
            let gallery_zoom_out_button_track = $('<div class="gallery_zoom_out_button_track splide__track"></div>');
            let gallery_zoom_out_button_list = $('<div class="gallery_zoom_out_button_list splide__list"></div>');
            let gallery_zoom_out_button_move = $('<div class="gallery_zoom_out_button_move splide__arrows"></div>');
            let gallery_zoom_out_button_move_left = $('<img src="/assets/images/svg/chevron_left_black.svg" class="gallery_zoom_out_button_move_left splide__arrow splide__arrow--prev" />');
            let gallery_zoom_out_button_move_right = $('<img src="/assets/images/svg/chevron_right_black.svg" class="gallery_zoom_out_button_move_right splide__arrow splide__arrow--next"/>');

            gallery_zoom_out.append(gallery_zoom_out_button_container);
            gallery_zoom_out_button_container.append(gallery_zoom_out_button_move);
            gallery_zoom_out_button_move.append(gallery_zoom_out_button_move_left);
            gallery_zoom_out_button_move.append(gallery_zoom_out_button_move_right);

            gallery_zoom_out_button_container.append(gallery_zoom_out_button_track);
            gallery_zoom_out_button_track.append(gallery_zoom_out_button_list);

            let imagesRemote = $('#'+button_id).find('.splide__slide:not(.splide__slide--clone)');
            imagesRemote.each(function(){
                var imageSrc = $(this).attr('data_src');
                var imageNode = $('<img src="'+ imageSrc +'" />');
                var itemNode = $('<div class="gallery_zoom_out_button_slide splide__slide"></div>');
                itemNode.append(imageNode);
                gallery_zoom_out_button_list.append(itemNode);
            });
            let zoomGallery =  setInterval(() => {
                clearInterval(zoomGallery);
                if($('#gallery_zoom_layer') && $('#gallerry_zoom_out_close')){
                    $('#gallerry_zoom_out_close, #gallery_zoom_layer').on('click',function(e){
                        if(e.target.id == 'gallerry_zoom_out_close' || e.target.id == 'gallery_zoom_layer'){
                            $('#gallery_zoom_layer').remove();}
                    });
                    let remoteObject = new Splide( '#gallery_zoom_out_button_container', {
                        rewind      : true,
                        isNavigation: true,
                        pagination  : false,
                        arrows      : true,
                        fixedWidth  : 100,
                        height : '18vh',

                        breakpoints : {
                            '600': {
                                fixedWidth  : 100,
                                height : '18vh',
                            }
                        }

                    } ).mount();

                    let screenObject = new Splide( '#gallery_zoom_out_container', {
                        type       :    'fade',
                        height     :    '78vh',
                        pagination :    false,
                        arrows     :    false,
                        swipeDistanceThreshold: '2rem',

                    } );
                    screenObject.sync( remoteObject ).mount();
                    screenObject.go(active_work);
                }
            }, 50);
        

        });
    }
    document.addEventListener( 'DOMContentLoaded', function () {
        showGallerry('product_detail_gallery_screen','product_detail_gallery_remote');
    });



</script>
