<?php

namespace App\Filament\Resources\Pages\Concerns;

use App\Filament\Resources\Pages\Schemas\PageForm;
use Livewire\Attributes\Renderless;

/**
 * Side-by-side live preview of the page / blog post editor
 * (resources/views/filament/live-preview-panel.blade.php calls this).
 */
trait HasLivePreview
{
    /** Website HTML of the CURRENT (unsaved) form values. No re-render of the form. */
    #[Renderless]
    public function livePreviewHtml(): string
    {
        $html = PageForm::previewHtml($this, $this->record ?? null);
        // sections fade in on scroll on the website; in the preview show them at once
        $css = '<style>.rv{opacity:1!important;transform:none!important}</style>';

        return preg_replace('~</head>~i', $css.'</head>', $html, 1) ?? $html;
    }
}
