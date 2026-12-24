<?php

namespace App\Support;

use Illuminate\Contracts\Translation\Loader;

/** Lays the words from the admin panel over Laravel's own translations, so __() gives them. */
class WordLoader implements Loader
{
    public function __construct(private Loader $files) {}

    public function load($locale, $group, $namespace = null)
    {
        $lines = $this->files->load($locale, $group, $namespace);

        return $group === '*' && $namespace === '*' ? array_merge($lines, Words::shown()) : $lines;
    }

    public function addNamespace($namespace, $hint)
    {
        $this->files->addNamespace($namespace, $hint);
    }

    public function addJsonPath($path)
    {
        $this->files->addJsonPath($path);
    }

    public function namespaces()
    {
        return $this->files->namespaces();
    }

    public function __call(string $method, array $values): mixed
    {
        return $this->files->{$method}(...$values);
    }
}
