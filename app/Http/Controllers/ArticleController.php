<?php

namespace App\Http\Controllers;

use App\Jobs\DeleteCloudinaryImageJob;
use App\Models\Article;
use App\Models\User;
use App\Services\LocalFileStorageService;
use App\Services\RichTextSanitizer;
use App\Services\VideoUrlHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class ArticleController extends Controller
{
    private function uploadToCloudinary($file, $folder = 'blog')
    {
        $cloudName = config('services.cloudinary.cloud_name');
        $apiKey = config('services.cloudinary.api_key');

        $url = "https://api.cloudinary.com/v1_1/{$cloudName}/image/upload";

        $fileContent = file_get_contents($file->getRealPath());

        \Log::info('Uploading to Cloudinary', [
            'file_size' => strlen($fileContent),
            'file_name' => $file->getClientOriginalName(),
        ]);

        $response = Http::attach(
            'file',
            $fileContent,
            $file->getClientOriginalName()
        )->post($url, [
            'api_key' => $apiKey,
            'folder' => $folder,
            'quality' => 'auto',
            'fetch_format' => 'auto',
            'resource_type' => 'auto',
        ]);

        \Log::info('Cloudinary response', [
            'status' => $response->status(),
            'has_url' => isset($response['secure_url']),
        ]);

        return $response->json();
    }

    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'category_id' => 'required|exists:categories,id',
            'description' => 'nullable|string',
            'cover_image' => 'nullable|string',
            'cover_image_public_id' => 'nullable|string',
            'cover_position_x' => 'nullable|integer|min:0|max:100',
            'cover_position_y' => 'nullable|integer|min:0|max:100',
        ]);

        $article = new Article;
        $article->title = $request->title;
        $article->slug = Str::slug($request->title).'-'.Str::random(8);
        $article->description = $request->description;
        $article->category_id = $request->category_id;
        $article->author_id = auth()->id();
        $article->status = 'draft';

        if ($request->cover_image) {
            $article->cover_image = $request->cover_image;
        }

        if ($request->cover_image_public_id) {
            $article->cover_image_public_id = $request->cover_image_public_id;
        }

        if ($request->filled('cover_position_x')) {
            $article->cover_position_x = (int) $request->cover_position_x;
        }

        if ($request->filled('cover_position_y')) {
            $article->cover_position_y = (int) $request->cover_position_y;
        }

        $article->save();

        return response()->json([
            'success' => true,
            'article_id' => $article->id,
            'message' => 'Article saved as draft.',
        ]);
    }

    public function uploadCover(Request $request)
    {
        try {
            // Browser sudah upload ke Cloudinary, kita cuma receive URL
            $request->validate([
                'image_url' => 'required|url',
                'public_id' => 'required|string',
            ]);

            \Log::info('Cover URL received from Cloudinary', [
                'url' => $request->image_url,
            ]);

            return response()->json([
                'success' => true,
                'url' => $request->image_url,
                'path' => $request->public_id,
            ]);

        } catch (\Exception $e) {
            \Log::error('Cover error: '.$e->getMessage());

            return response()->json(['error' => 'Server error'], 500);
        }
    }

    public function uploadImage(Request $request)
    {
        try {
            // Browser sudah upload langsung ke Cloudinary,
            // kita cuma receive dan validate URL-nya
            $request->validate([
                'image_url' => 'required|url',
                'public_id' => 'required|string',
            ]);

            \Log::info('Image URL received from Cloudinary', [
                'url' => $request->image_url,
                'public_id' => $request->public_id,
            ]);

            return response()->json([
                'success' => true,
                'url' => $request->image_url,
                'path' => $request->public_id,
            ]);

        } catch (\Exception $e) {
            \Log::error('Upload error: '.$e->getMessage());

            return response()->json(['error' => 'Server error'], 500);
        }
    }

   public function saveSections(Request $request, Article $article)
    {
        if ($article->author_id !== auth()->id()) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'sections' => 'required|array|min:1|max:20',
            'sections.*.id' => 'nullable|integer',
            'sections.*.client_id' => 'nullable|string|max:100',
            'sections.*.type' => 'required|in:text,image,video,gif',
            'sections.*.content' => 'required|string|max:50000',
            'sections.*.public_id' => 'nullable|string',
            'tag_ids' => 'nullable|array|max:5',
            'tag_ids.*' => 'integer|exists:tags,id',
            'cover_image' => 'nullable|string',
            'cover_position_x' => 'nullable|integer|min:0|max:100',
            'cover_position_y' => 'nullable|integer|min:0|max:100',
            'sections.*.image_position_x' => ['nullable','integer','min:0','max:100',],
            'sections.*.image_position_y' => ['nullable','integer','min:0','max:100',],
        ]);
        
        $validator->after(function ($validator) use ($request) {
            foreach (($request->input('sections', [])) as $index => $section) {
                if (
                    !is_array($section) ||
                    !isset($section['type'], $section['content']) ||
                    !is_string($section['content'])
                ) {
                    continue;
                }

                $content = $section['content'];

                if ($section['type'] === 'text') {
                    // Remove HTML tags and decode HTML entities before counting.
                    $plainText = html_entity_decode(
                        strip_tags($content),
                        ENT_QUOTES | ENT_HTML5,
                        'UTF-8'
                    );

                    // Count Unicode characters, including emoji code points.
                    $charCount = mb_strlen($plainText, 'UTF-8');

                    if ($charCount > 10000) {
                        $validator->errors()->add(
                            "sections.{$index}.content",
                            'This section exceeds the 10,000-character limit. Please continue writing in a new section.'
                        );
                    }
                } else {
                    // Preserve the existing payload limit for image, video, and GIF.
                    if (strlen($content) > 10000) {
                        $validator->errors()->add(
                            "sections.{$index}.content",
                            'The content field must not be greater than 10000 characters.'
                        );
                    }
                }
            }
        });


        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        \Log::info('Saving sections', [
            'article_id' => $article->id,
            'section_count' => count($request->sections),
        ]);

        $sanitizer = app(RichTextSanitizer::class);

        $savedSections = [];

        \DB::transaction(function () use (
            $request,
            $article,
            $sanitizer,
            &$savedSections
        ) {

            // Update article metadata
            $article->title = trim($request->title);
            $article->description = $request->description;
            $article->save();

            $existingSections = $article->sections()
                ->get()
                ->keyBy('id');
            $incomingSectionIds = [];

            foreach ($request->sections as $index => $section) {

                $sectionId = $section['id'] ?? null;

                /*
                * Existing section
                */
                if ($sectionId !== null) {

                    /*
                    * Security check:
                    * The section must belong to this article.
                    */
                    $existingSection = $existingSections->get($sectionId);

                    if (!$existingSection) {
                        throw \Illuminate\Validation\ValidationException::withMessages([
                            'sections' => [
                                "Invalid section ID: {$sectionId}."
                            ]
                        ]);
                    }

                    $content = $section['content'];

                    if ($section['type'] === 'text') {
                        $content = $sanitizer->sanitize($content);
                    }

                    $existingSection->update([
                        'type' => $section['type'],
                        'content' => $content,
                        'image_public_id' => $section['public_id'] ?? null,
                        'order' => $index + 1,
                        'image_position_x' => $section['image_position_x'] ?? 50,
                        'image_position_y' => $section['image_position_y'] ?? 50,
                    ]);

                    $incomingSectionIds[] = $existingSection->id;

                    $savedSections[] = [
                        'client_id' => $section['client_id'] ?? null,
                        'id' => $existingSection->id,
                    ];

                    continue;
                }

                /*
                * New section
                */
                $content = $section['content'];

                if ($section['type'] === 'text') {
                    $content = $sanitizer->sanitize($content);
                }

                $newSection = $article->sections()->create([
                    'type' => $section['type'],
                    'content' => $content,
                    'image_public_id' => $section['public_id'] ?? null,
                    'order' => $index + 1,
                    'image_position_x' => $section['image_position_x'] ?? 50,
                    'image_position_y' => $section['image_position_y'] ?? 50,
                ]);

                $incomingSectionIds[] = $newSection->id;

                $savedSections[] = [
                    'client_id' => $section['client_id'] ?? null,
                    'id' => $newSection->id,
                ];
            }

            /*
            * Delete sections that existed in the database
            * but are no longer present in the editor.
            *
            * Eloquent delete() is intentionally used so
            * ArticleSectionObserver still runs.
            */
            $sectionsToDelete = $existingSections
                ->filter(function ($section) use ($incomingSectionIds) {
                    return !in_array($section->id, $incomingSectionIds);
                });

            foreach ($sectionsToDelete as $section) {
                $section->delete();
            }

            /*
            * Sync tags with the article.
            * tag_ids are nullable (optional), defaults to empty array.
            */
            $tagIds = $request->tag_ids ?? [];
            $article->tags()->sync($tagIds);

            /*
            * Handle cover image update if provided and different from current.
            */
            if ($request->cover_image && $request->cover_image !== $article->cover_image) {
                $oldCover = $article->cover_image;
                $article->cover_image = $request->cover_image;
                $article->save();

                // Delete old local cover file if it exists and is a local path
                if ($oldCover) {
                    $fileService = app(LocalFileStorageService::class);
                    if ($fileService->isLocalPath($oldCover)) {
                        // Attempt deletion, log result but don't fail the request
                        try {
                            $fileService->delete($oldCover);
                        } catch (\Exception $e) {
                            \Log::warning('Failed to delete old cover file', [
                                'path' => $oldCover,
                                'error' => $e->getMessage(),
                            ]);
                        }
                    }
                }
            }

            /*
            * Cover focal point (object-position, 0-100). Saved independently of the
            * cover file so repositioning alone never touches the stored image.
            */
            if ($request->filled('cover_position_x') || $request->filled('cover_position_y')) {
                $article->cover_position_x = (int) $request->input('cover_position_x', $article->cover_position_x ?? 50);
                $article->cover_position_y = (int) $request->input('cover_position_y', $article->cover_position_y ?? 50);
                $article->save();
            }
        });

        return response()->json([
            'success' => true,
            'sections' => $savedSections,
        ]);
    }

    public function previewVideo(Request $request, Article $article)
    {
        // Verify user owns this article
        if ($article->author_id !== auth()->id()) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $request->validate([
            'url' => 'required|string|max:500',
        ]);

        $url = trim($request->url);
        $videoHelper = app(VideoUrlHelper::class);

        // Check if URL is valid
        if (! $videoHelper->isValidVideoUrl($url)) {
            return response()->json([
                'valid' => false,
                'message' => 'Invalid or unsupported video URL',
            ]);
        }

        // Generate embed HTML
        $embedHtml = $videoHelper->generateEmbedHtml($url);

        if ($embedHtml === null) {
            return response()->json([
                'valid' => false,
                'message' => 'Could not generate preview for this URL',
            ]);
        }

        // Return embed HTML for display
        return response()->json([
            'valid' => true,
            'provider' => $videoHelper->getProviderType($url),
            'embedHtml' => $embedHtml,
        ]);
    }

    public function deleteUnsavedImage(Request $request, Article $article)
    {
        // Verify user owns this article
        if ($article->author_id !== auth()->id()) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        // Accept either public_id (Cloudinary) or local_path (local storage)
        $request->validate([
            'public_id' => 'nullable|string',
            'local_path' => 'nullable|string',
        ]);

        $publicId = $request->public_id;
        $localPath = $request->local_path;

        if (! $publicId && ! $localPath) {
            return response()->json([
                'error' => 'Either public_id or local_path must be provided',
            ], 422);
        }

        \Log::info('Cleanup request for unsaved image', [
            'article_id' => $article->id,
            'has_public_id' => ! empty($publicId),
            'has_local_path' => ! empty($localPath),
            'user_id' => auth()->id(),
        ]);

        // Handle local file deletion
        if ($localPath) {
            $fileService = app(LocalFileStorageService::class);
            $deleted = $fileService->delete($localPath);
            \Log::info('Deleted unsaved local image', [
                'article_id' => $article->id,
                'path' => $localPath,
                'success' => $deleted,
            ]);
        }

        // Handle Cloudinary deletion
        if ($publicId) {
            dispatch(new DeleteCloudinaryImageJob($publicId, 'unsaved_section_image'));
            \Log::info('Queued Cloudinary deletion for unsaved image', [
                'article_id' => $article->id,
                'public_id' => $publicId,
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Image cleanup queued.',
        ]);
    }

    public function submit(Request $request, Article $article)
    {
        if ($article->author_id !== auth()->id()) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $article->status = 'pending';
        $article->save();

        // Notify admins if article was just submitted for review
        if ($article->wasChanged('status')) {
            User::whereIn('role', ['admin', 'super_admin'])
                ->get()
                ->each(fn($admin) => $admin->notify(
                    new \App\Notifications\ArticleSubmittedForReviewNotification($article)
                ));
        }

        return response()->json([
            'success' => true,
            'message' => 'Article submitted for review.',
        ]);
    }

    public function getArticle($id)
    {
        $article = Article::findOrFail($id);

        if ($article->author_id !== auth()->id()) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $sections = $article->sections->sortBy('order')->values();

        return response()->json([
            'success' => true,
            'article_id' => $article->id,
            'title' => $article->title,
            'description' => $article->description,
            'category' => $article->category->name ?? '',
            'category_id' => $article->category_id,
            'cover_image' => $article->cover_image,
            'cover_position_x' => $article->cover_position_x ?? 50,
            'cover_position_y' => $article->cover_position_y ?? 50,
            'status' => $article->status,
            'tags' => $article->tags->map(fn ($t) => [
                'id' => $t->id,
                'name' => $t->name,
                'slug' => $t->slug,
            ])->toArray(),
            'sections' => $sections->map(fn ($s) => [
                'id' => $s->id,
                'type' => $s->type,
                'content' => $s->content,
                'public_id' => $s->image_public_id,
                'image_position_x' => $s->image_position_x ?? 50,
                'image_position_y' => $s->image_position_y ?? 50,
            ])->toArray(),
        ]);
    }
}
