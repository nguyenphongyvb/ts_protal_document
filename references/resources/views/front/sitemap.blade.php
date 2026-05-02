<?php echo '<?xml version="1.0" encoding="UTF-8"?>'; ?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
    @foreach ($pages as $page)
        <url>
            <loc>{{$website}}/{{ $page->link }}</loc>
            @if($page->updated_at)
            <lastmod>{{ $page->updated_at->toAtomString() }}</lastmod>
            @else
            <lastmod>{{ $page->created_at->toAtomString() }}</lastmod>
            @endif
            <changefreq>daily</changefreq>
            <priority>0.9</priority>
        </url>
    @endforeach

    @foreach ($productsMenu as $productLv1)
        <url>
            <loc>{{route('front.product.lv1', ['slug' => $productLv1->slug])}}</loc>
            @if($productLv1->updated_at)
            <lastmod>{{ $productLv1->updated_at->toAtomString() }}</lastmod>
            @else
            <lastmod>{{ $productLv1->created_at->toAtomString() }}</lastmod>
            @endif
            <changefreq>daily</changefreq>
            <priority>0.9</priority>
        </url>
        @isset($productLv1->childrenHierarchyItems)
            @foreach ($productLv1->childrenHierarchyItems as $productLv2)
                <url>
                    <loc>{{route('front.product.lv2', ['slug' => $productLv2->slug])}}</loc>
                    @if($productLv2->updated_at)
                    <lastmod>{{ $productLv2->updated_at->toAtomString() }}</lastmod>
                    @else
                    <lastmod>{{ $productLv2->created_at->toAtomString() }}</lastmod>
                    @endif
                    <changefreq>daily</changefreq>
                    <priority>0.8</priority>
                </url>
                @isset($productLv2->childrenHierarchyItems)
                    @foreach ($productLv2->childrenHierarchyItems as $productLv3)
                        <url>
                            <loc>{{route('front.product.lv3', ['slug' => $productLv3->slug])}}</loc>
                            @if($productLv3->updated_at)
                            <lastmod>{{ $productLv3->updated_at->toAtomString() }}</lastmod>
                            @else
                            <lastmod>{{ $productLv3->created_at->toAtomString() }}</lastmod>
                            @endif
                            <changefreq>daily</changefreq>
                            <priority>0.8</priority>
                        </url>
                        @isset($productLv3->childrenHierarchyItems)
                            @foreach ($productLv3->childrenHierarchyItems as $product)
                                <url>
                                    <loc>{{route('front.product.detail', ['slug' => $product->slug])}}</loc>
                                    @if($product->updated_at)
                                    <lastmod>{{ $product->updated_at->toAtomString() }}</lastmod>
                                    @else
                                    <lastmod>{{ $product->created_at->toAtomString() }}</lastmod>
                                    @endif
                                    <changefreq>daily</changefreq>
                                    <priority>0.7</priority>
                                </url>
                            @endforeach
                        @endisset
                    @endforeach
                @endisset
            @endforeach
        @endisset
    @endforeach

    @foreach ($postsMenu as $postLv1)
        <url>
            <loc>{{route('front.article.lv1', ['slug' => $postLv1->slug])}}</loc>
            @if($postLv1->updated_at)
            <lastmod>{{ $postLv1->updated_at->toAtomString() }}</lastmod>
            @else
            <lastmod>{{ $postLv1->created_at->toAtomString() }}</lastmod>
            @endif
            <changefreq>daily</changefreq>
            <priority>0.9</priority>
        </url>
        @isset($postLv1->childrenMenuInfo)
            @foreach ($postLv1->childrenMenuInfo as $post)
                <url>
                    <loc>{{route('front.article.detail', ['slug' => $post->slug])}}</loc>
                    @if($post->updated_at)
                    <lastmod>{{ $post->updated_at->toAtomString() }}</lastmod>
                    @else
                    <lastmod>{{ $post->created_at->toAtomString() }}</lastmod>
                    @endif
                    <changefreq>daily</changefreq>
                    <priority>0.7</priority>
                </url>
            @endforeach
        @endisset
    @endforeach

    @foreach ($introductionsMenu as $introduction)
        <url>
            <loc>{{route('front.introduction.detail', ['slug' => $introduction->slug])}}</loc>
            @if($introduction->updated_at)
            <lastmod>{{ $introduction->updated_at->toAtomString() }}</lastmod>
            @else
            <lastmod>{{ $introduction->created_at->toAtomString() }}</lastmod>
            @endif
            <changefreq>daily</changefreq>
            <priority>0.7</priority>
        </url>
    @endforeach

    @foreach ($policiesMenu as $policy)
        <url>
            <loc>{{route('front.policy.detail', ['slug' => $policy->slug])}}</loc>
            @if($policy->updated_at)
            <lastmod>{{ $policy->updated_at->toAtomString() }}</lastmod>
            @else
            <lastmod>{{ $policy->created_at->toAtomString() }}</lastmod>
            @endif
            <changefreq>daily</changefreq>
            <priority>0.7</priority>
        </url>
    @endforeach

    @foreach ($supportsMenu as $support)
        <url>
            <loc>{{route('front.support.detail', ['slug' => $support->slug])}}</loc>
            @if($support->updated_at)
            <lastmod>{{ $support->updated_at->toAtomString() }}</lastmod>
            @else
            <lastmod>{{ $support->created_at->toAtomString() }}</lastmod>
            @endif
            <changefreq>daily</changefreq>
            <priority>0.7</priority>
        </url>
    @endforeach

    @foreach ($recruitmentsMenu as $recruitment)
        <url>
            <loc>{{route('front.recruit.detail', ['slug' => $recruitment->slug])}}</loc>
            @if($recruitment->updated_at)
            <lastmod>{{ $recruitment->updated_at->toAtomString() }}</lastmod>
            @else
            <lastmod>{{ $recruitment->created_at->toAtomString() }}</lastmod>
            @endif
            <changefreq>daily</changefreq>
            <priority>0.7</priority>
        </url>
    @endforeach
</urlset>