<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Routing\Controller as BaseController;

class Controller extends BaseController
{
    use AuthorizesRequests, ValidatesRequests;

    /**
     * Render action buttons for DataTables rows using CSRF-protected forms for mutating actions.
     */
    protected function renderActionButtons(
        ?string $editUrl = null,
        ?string $deleteUrl = null,
        ?string $showUrl = null,
        ?string $restoreUrl = null,
        bool $disableEdit = false,
        bool $disableDelete = false,
        bool $disableShow = false,
        bool $disableRestore = false,
    ): string {
        $csrf = csrf_token();
        $html = '<nobr>';

        if ($restoreUrl !== null) {
            $disabledAttr = $disableRestore ? ' disabled aria-disabled="true"' : '';
            $disabledClass = $disableRestore ? ' disabled' : '';
            $html .= '<form method="POST" action="'.e($restoreUrl).'" class="d-inline js-confirm-action" data-confirm="Are you sure you want to restore this record?" data-confirm-title="Restore Record" data-confirm-button="Yes, restore it">'
                .'<input type="hidden" name="_token" value="'.e($csrf).'">'
                .'<button type="submit" class="btn btn-xs btn-default text-success mx-1 shadow'.$disabledClass.'" title="Restore"'.$disabledAttr.'>'
                .'<i class="fa fa-lg fa-fw fa-trash-restore"></i>'
                .'</button></form>';
        }

        if ($editUrl !== null) {
            $disabledClass = $disableEdit ? ' disabled' : '';
            $html .= '<a href="'.e($editUrl).'" class="'.$disabledClass.'">'.(string) config('lapdash.btn-edit').'</a>';
        }

        if ($deleteUrl !== null) {
            $disabledAttr = $disableDelete ? ' disabled aria-disabled="true"' : '';
            $disabledClass = $disableDelete ? ' disabled' : '';
            $html .= '<form method="POST" action="'.e($deleteUrl).'" class="d-inline js-confirm-action" data-confirm="Are you sure you want to delete this record?" data-confirm-title="Delete Record" data-confirm-button="Yes, delete it">'
                .'<input type="hidden" name="_token" value="'.e($csrf).'">'
                .'<input type="hidden" name="_method" value="DELETE">'
                .'<button type="submit" class="btn btn-xs btn-default text-danger mx-1 shadow'.$disabledClass.'" title="Delete"'.$disabledAttr.'>'
                .'<i class="fa fa-lg fa-fw fa-trash"></i>'
                .'</button></form>';
        }

        if ($showUrl !== null) {
            $disabledClass = $disableShow ? ' disabled' : '';
            $html .= '<a href="'.e($showUrl).'" class="'.$disabledClass.'">'.(string) config('lapdash.btn-view').'</a>';
        }

        return $html.'</nobr>';
    }
}
