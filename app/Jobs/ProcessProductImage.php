<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class ProcessProductImage implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $taskId) {}

    public function handle(): void
    {
        $task = DB::table('media_tasks')->where('id', $this->taskId);
        $row = $task->first();
        if (! $row || $row->state !== 'pending') {
            return;
        }
        try {
            $disk = Storage::disk('local');
            $bytes = $disk->get($row->original);
            $info = getimagesizefromstring($bytes);
            if (! $info || $info[0] * $info[1] > 16000000 || ! in_array($info['mime'], ['image/png', 'image/jpeg', 'image/webp'], true)) {
                throw new \RuntimeException;
            }
            if (class_exists(\Imagick::class)) {
                $im = new \Imagick;
                $im->readImageBlob($bytes);
                $im->setIteratorIndex(0);
                $im->autoOrient();
                $im->stripImage();
                if (max($info[0], $info[1]) > 1200) {
                    $im->thumbnailImage(1200, 1200, true);
                }
                $im->setImageFormat('webp');
                $im->setImageCompressionQuality(86);
                $data = $im->getImageBlob();
            } else {
                $im = imagecreatefromstring($bytes);
                $scale = min(1, 1200 / max($info[0], $info[1]));
                $im = imagescale($im, max(1, (int) ($scale * $info[0])), max(1, (int) ($scale * $info[1])));
                ob_start();
                try {
                    imagewebp($im, null, 86);
                    $data = ob_get_contents();
                } finally {
                    ob_end_clean();
                }
            }
            $name = Str::uuid().'.webp';
            if (! $data || ! $disk->put('catalogue/'.$name, $data)) {
                throw new \RuntimeException;
            }
            DB::transaction(function () use ($row, $task, $name) {
                DB::table('variants')->where('id', $row->variant_id)->lockForUpdate()->first();
                $latest = DB::table('media_tasks')->where('variant_id', $row->variant_id)->max('id') === $row->id;
                if ($latest) {
                    DB::table('variants')->where('id', $row->variant_id)->update(['image' => $name, 'version' => DB::raw('version+1'), 'updated_at' => now()]);
                }
                $task->update(['state' => $latest ? 'ready' : 'superseded', 'updated_at' => now()]);
            });
        } catch (Throwable) {
            $task->update(['state' => 'failed', 'updated_at' => now()]);
        }
    }
}
