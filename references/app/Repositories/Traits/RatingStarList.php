<?php

namespace App\Repositories\Traits;

trait RatingStarList {
    private function getRatingStarList($averagePoint){
        switch(true){
            case $averagePoint <= 0:
                $starArr = ['empty','empty','empty','empty','empty'];
                break;
            case $averagePoint > 0 && $averagePoint <= 0.5:
                $starArr = ['half','empty','empty','empty','empty'];
                break;
            case $averagePoint > 0.5 && $averagePoint <= 1:
                $starArr = ['full','empty','empty','empty','empty'];
                break;
            case $averagePoint > 1 && $averagePoint <= 1.5:
                $starArr = ['full','half','empty','empty','empty'];
                break;
            case $averagePoint > 1.5 && $averagePoint <= 2:
                $starArr = ['full','full','empty','empty','empty'];
                break;
            case $averagePoint > 2 && $averagePoint <= 2.5:
                $starArr = ['full','full','half','empty','empty'];
                break;
            case $averagePoint > 2.5 && $averagePoint <= 3:
                $starArr = ['full','full','full','empty','empty'];
                break;
            case $averagePoint > 3 && $averagePoint <= 3.5:
                $starArr = ['full','full','full','half','empty'];
                break;
            case $averagePoint > 3.5 && $averagePoint <= 4:
                $starArr = ['full','full','full','full','empty'];
                break;
            case $averagePoint > 4 && $averagePoint <= 4.5:
                $starArr = ['full','full','full','full','half'];
                break;
            case $averagePoint > 4.5:
                $starArr = ['full','full','full','full','full'];
                break;
            default:
                $starArr = ['empty','empty','empty','empty','empty'];
                break;
        }
        return $starArr;
    }

    public function getSeparateStarList(&$product){
        $starList = [
            1 => ['qty' => 0, "percentage" => 0],
            2 => ['qty' => 0, "percentage" => 0],
            3 => ['qty' => 0, "percentage" => 0],
            4 => ['qty' => 0, "percentage" => 0],
            5 => ['qty' => 0, "percentage" => 0],

        ];
        if($product->totalRating){
            $starList[1] = [
                "qty" => $product->oneRating,
                "percentage" => round(($product->oneRating/$product->totalRating)*100, 0)
            ];
            $starList[2] = [
                "qty" => $product->twoRating,
                "percentage" => round(($product->twoRating/$product->totalRating)*100, 0)
            ];
            $starList[3] = [
                "qty" => $product->threeRating,
                "percentage" => round(($product->threeRating/$product->totalRating)*100, 0)
            ];
            $starList[4] = [
                "qty" => $product->fourRating,
                "percentage" => round(($product->fourRating/$product->totalRating)*100, 0)
            ];
            $starList[5] = [
                "qty" => $product->fiveRating,
                "percentage" => round(($product->fiveRating/$product->totalRating)*100, 0)
            ];
        }
        return $starList;
    }
}
