<?php

    namespace App\Contracts\KiotViet;

    interface KiotVietImageServiceConstract{
        public function downloadImage($externalImageUrl, $fullImageName);
        public function removeImage($imageUrl);

        public function convertInternalName($externalImageUrl, $productKiot);
        public function getFullInternalUrl($fullImageName);
        public function getFullInternalThumbUrl($fullInternalImageUrl, $suffix = null);
        public function pushProductImagesInfo($productKiotId, $images);

        public function pushOnDownloadImageQueue($imageUrl, $fullImageName);
        public function pushOnRemoveImage($imageUrl);


        public function fixedUpdateImages();

    
    }
