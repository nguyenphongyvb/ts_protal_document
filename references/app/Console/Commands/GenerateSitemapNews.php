<?php

namespace App\Console\Commands;

use App\Models\PostModel;
use Illuminate\Console\Command;
use stdClass;

class GenerateSitemapNews extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'command:GenerateSitemapNews';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Xuất ra 1 tệp sitemap dành riêng cho mục tin tức';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
       $posts = PostModel::get();
       $postArrays = [];
       foreach($posts as $post){
        $postInfo = new stdClass();
        $postInfo->slug = $post->slug;
        $postInfo->title = $post->title;
        $postInfo->created_at = date($post->created_at);
        array_push($postArrays,$postInfo);
       }

       $xmlContent = '<?xml version="1.0" encoding="UTF-8"?>';
        $xmlContent .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" 
        xmlns:news="http://www.google.com/schemas/sitemap-news/0.9">';

        foreach ($posts as $post) {
            $xmlContent .= '<url>';
            $xmlContent .= '<loc>' . url('/tin-tuc/' . $post->slug) . '</loc>';

            $xmlContent .= '<news:news>';
            $xmlContent .= '<news:publication>';
            $xmlContent .=  '<news:name>tuyetson.vn</news:name>';
            $xmlContent .= '<news:language>vi</news:language>';
            $xmlContent .=  '</news:publication>';
            $xmlContent .= '<news:publication_date>'.$post->created_at->toDateString().'</news:publication_date>';
            $xmlContent .= '<news:title>'.htmlspecialchars($post->title, ENT_XML1, 'UTF-8').'</news:title>';
            $xmlContent .= '</news:news>';
            $xmlContent .= '</url>';
        }

        $xmlContent .= '</urlset>';
        file_put_contents(public_path('sitemap_news.xml'), $xmlContent);
        $this->info('Sitemap News has been generated.');
        return 0;
    }
}
