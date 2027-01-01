<?php

declare(strict_types=1);

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use App\Support\Alternates;
use App\Support\SiteChrome;
use Finishing\Content\Actions\GetArticle;
use Finishing\Content\Actions\GetBlogIndex;
use Finishing\Content\Models\Post;
use Finishing\Content\Models\PostCategory;
use Finishing\Seo\Actions\BuildSeoData;
use Finishing\Seo\Data\SeoPageContext;
use Finishing\Seo\Schema\PageSchema;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The blog home, a category page and one article.
 *
 * Article URLs are `/blog/{slug}` with the category out of the path (ADR 8),
 * so re-categorising a post never moves it and never needs a redirect.
 */
class BlogController extends Controller
{
    public function index(Request $request, GetBlogIndex $action, SiteChrome $chrome, BuildSeoData $seo): View
    {
        $locale = app()->getLocale();
        $search = trim((string) $request->query('q', ''));
        $index = $action->handle($locale, search: $search === '' ? null : $search);

        $url = lroute('blog.index');

        return view('pages.blog', [
            'seo' => $seo->handle(SeoPageContext::forIndex(
                title: (string) __('blog.hT'),
                description: (string) __('blog.hD'),
                alternates: Alternates::forRoute('blog.index'),
                crumbs: [
                    ['name' => (string) __('crumbHome'), 'url' => lroute('home')],
                    ['name' => (string) __('blog.hE'), 'url' => null],
                ],
                graphs: array_filter([
                    PageSchema::blog((string) __('blog.hT'), $url, (string) __('blog.hD')),
                ]),
                // A searched listing is a filtered listing, and an empty blog is
                // a page with nothing on it.
                indexable: $search === '' && $chrome->hasPosts(),
                canonical: $url,
            )),
            'index' => $index,
            'search' => $search,
            'scopeItems' => $chrome->homepage()->scopeItems($locale),
        ]);
    }

    public function category(string $slug, GetBlogIndex $action, BuildSeoData $seo): View
    {
        $locale = app()->getLocale();

        $category = PostCategory::query()
            ->where('is_active', true)
            ->where('slug', $slug)
            ->first();

        if ($category === null || ! $category->isSeoIndexable()) {
            throw new NotFoundHttpException;
        }

        $index = $action->handle($locale, category: $category);
        $url = lroute('blog.category', $category->slug);
        $name = (string) $category->getTranslation('name', $locale);

        return view('pages.blog-category', [
            'seo' => $seo->handle(SeoPageContext::forRecord(
                record: $category,
                alternates: Alternates::forTranslatable(
                    'blog.category',
                    $category->slug,
                    $category->getTranslations('name'),
                ),
                crumbs: [
                    ['name' => (string) __('crumbHome'), 'url' => lroute('home')],
                    ['name' => (string) __('blog.hE'), 'url' => lroute('blog.index')],
                    ['name' => $name, 'url' => null],
                ],
                graphs: array_filter([
                    PageSchema::collectionPage($name, $url, $category->getTranslation('description', $locale, false) ?: null),
                ]),
            )),
            'category' => $category,
            'categoryName' => $name,
            'index' => $index,
        ]);
    }

    public function show(string $slug, GetArticle $action, SiteChrome $chrome, BuildSeoData $seo): View
    {
        $locale = app()->getLocale();

        $post = Post::query()
            ->published()
            ->with(['category', 'author.media', 'services', 'faqs', 'media'])
            ->where('slug', $slug)
            ->first();

        if ($post === null) {
            throw new NotFoundHttpException;
        }

        $article = $action->handle($post, $locale);
        $url = lroute('blog.show', $post->slug);

        $crumbs = [
            ['label' => __('blog.hE'), 'url' => lroute('blog.index')],
            ['label' => $article->categoryName, 'url' => $article->categoryUrl],
            ['label' => $article->title, 'current' => true],
        ];

        $schemaCrumbs = [['name' => (string) __('crumbHome'), 'url' => lroute('home')]];
        foreach ($crumbs as $crumb) {
            $schemaCrumbs[] = ['name' => (string) $crumb['label'], 'url' => $crumb['url'] ?? null];
        }

        return view('pages.article', [
            'seo' => $seo->handle(SeoPageContext::forRecord(
                record: $post,
                alternates: Alternates::forTranslatable(
                    'blog.show',
                    $post->slug,
                    $post->getTranslations('title'),
                ),
                crumbs: $schemaCrumbs,
                graphs: array_values(array_filter([
                    PageSchema::blogPosting(
                        headline: $article->title,
                        url: $url,
                        description: $article->excerpt,
                        published: $post->published_at,
                        modified: $post->updated_at,
                        // The company's name typed as a byline is not a person.
                        authorName: in_array($article->authorName, $chrome->company()->name, true) ? null : $article->authorName,
                        authorUrl: $article->authorUrl,
                        publisherName: trim((string) ($chrome->company()->name[$locale] ?? '')) ?: null,
                        image: $article->cover->url,
                    ),
                    PageSchema::faqPage($article->faqs),
                ])),
            )),
            'crumbs' => $crumbs,
            'post' => $post,
            'article' => $article,
        ]);
    }
}
