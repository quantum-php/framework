<?php

/**
 * Quantum PHP Framework
 * An open-source software development framework for PHP
 * @link https://quantumphp.io
 */

namespace {{MODULE_NAMESPACE}}\Services;

use Quantum\Storage\Exceptions\FileUploadException;
use Quantum\Storage\Exceptions\FileSystemException;
use Quantum\Environment\Exceptions\EnvException;
use Quantum\Config\Exceptions\ConfigException;
use {{MODULE_NAMESPACE}}\Transformers\PostTransformer;
use Quantum\Model\Exceptions\ModelException;
use Quantum\App\Exceptions\BaseException;
use Quantum\Storage\UploadedFile;
use {{MODULE_NAMESPACE}}\DTOs\PostDTO;
use {{MODULE_NAMESPACE}}\Models\User;
use {{MODULE_NAMESPACE}}\Models\Post;
use Quantum\Di\Exceptions\DiException;
use Quantum\Model\ModelCollection;
use Gumlet\ImageResizeException;
use Quantum\Service\Service;
use Quantum\Model\DbModel;

/**
 * Class PostService
 * @package Modules\{{MODULE_NAME}}
 */
class PostService extends Service
{
    private Post $model;

    private PostTransformer $transformer;

    /**
     * @throws ModelException
     */
    public function __construct(PostTransformer $transformer)
    {
        $this->model = model(Post::class);

        $this->transformer = $transformer;
    }

    /**
     * Get posts
     * @throws BaseException
     * @throws ModelException
     */
    public function getPosts(?int $perPage = null, ?int $currentPage = null, ?string $search = null)
    {
        $query = $this->model
            ->joinTo(model(User::class))
            ->select(
                'posts.uuid',
                'title',
                'content',
                'posts.image',
                'posts.updated_at',
                ['users.firstname' => 'firstname'],
                ['users.lastname' => 'lastname'],
                ['users.uuid' => 'user_directory']
            )
            ->orderBy('posts.updated_at', 'desc');

        if ($search) {
            $searchTerm = '%' . $search . '%';

            $criterias = [
                ['title', 'LIKE', $searchTerm],
                ['content', 'LIKE', $searchTerm]
            ];

            $query->criterias($criterias);
        }

        return $perPage ? $query->paginate($perPage, $currentPage) : $query->get();
    }

    /**
     * Get post
     * @throws BaseException
     * @throws ModelException
     */
    public function getPost(string $uuid): ?Post
    {
        return $this->model
            ->joinTo(model(User::class))
            ->criteria('uuid', '=', $uuid)
            ->select(
                'posts.uuid',
                'user_uuid',
                'title',
                'content',
                'posts.image',
                'posts.updated_at',
                ['users.firstname' => 'firstname'],
                ['users.lastname' => 'lastname'],
                ['users.uuid' => 'user_directory']
            )
            ->first();
    }

    /**
     * Get my posts
     * @throws BaseException
     * @throws ModelException
     */
    public function getMyPosts(string $userUuid): ?ModelCollection
    {
        return $this->model
            ->joinTo(model(User::class))
            ->criteria('user_uuid', '=', $userUuid)
            ->select(
                'posts.uuid',
                'title',
                'content',
                'posts.image',
                'posts.updated_at',
                ['users.firstname' => 'firstname'],
                ['users.lastname' => 'lastname'],
                ['users.uuid' => 'user_directory']
            )
            ->get();
    }

    /**
     * Add post
     * @throws BaseException
     * @throws ModelException
     */
    public function addPost(PostDTO $postDto): Post
    {
        $uuid = uuid_ordered();

        $post = $this->model->create();
        $post->fill(array_merge(['uuid' => $uuid], $postDto->toArray()));
        $post->save();

        return $this->getPost($uuid);
    }

    /**
     * Update post
     * @throws BaseException
     * @throws ModelException
     */
    public function updatePost(string $uuid, PostDTO $postDto): Post
    {
        $post = $this->model->findOneBy('uuid', $uuid);
        $post->fill($postDto->toArray());
        $post->save();

        return $this->getPost($post->uuid);
    }

    /**
     * Deletes post
     */
    public function deletePost(string $uuid): bool
    {
        return $this->model->findOneBy('uuid', $uuid)->delete();
    }

    /**
     * Delete posts table
     * @throws ModelException
     */
    public function deleteAllPosts()
    {
        $this->model->truncate();
    }

    /**
     * Saves the post images
     * @throws EnvException
     * @throws FileSystemException
     * @throws FileUploadException
     * @throws ImageResizeException
     * @throws BaseException
     */
    public function saveImage(UploadedFile $uploadedFile, string $imageDirectory, string $imageName): string
    {
        $uploadedFile->setName($imageName . '-' . random_number());
        $uploadedFile->save(uploads_dir() . DS . $imageDirectory);

        return $uploadedFile->getNameWithExtension();
    }

    /**
     * Deletes the post image
     * @throws BaseException
     * @throws DiException
     * @throws ReflectionException
     * @throws ConfigException
     */
    public function deleteImage(string $imagePath)
    {
        if (fs()->exists(uploads_dir() . DS . $imagePath)) {
            fs()->remove(uploads_dir() . DS . $imagePath);
        }
    }


    /**
     * Transforms the data
     */
    public function transformData(array $posts): array
    {
        return transform($posts, $this->transformer);
    }
}

