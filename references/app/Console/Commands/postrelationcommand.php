<?php

namespace App\Console\Commands;

use App\Models\PostRealtionToProductModel;
use Illuminate\Console\Command;

class postrelationcommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'postrelation';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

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
        $postrelation = new PostRealtionToProductModel();
        $postrelation->id_product = 4608;
        $postrelation->id_post = 94;
        $postrelation->save();
        return 0;
    }
}
