<?php
namespace EvolutionCMS\DocumentManager\Listeners;

use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\Eloquent\Model;

/**
 * Converts the new document events fired by DocumentManager into the legacy
 * events expected by existing plugins.
 */
class LegacyEventBridge
{
    /**
     * @param  \Illuminate\Contracts\Events\Dispatcher  $events
     * @return void
     */
    public static function register(Dispatcher $events)
    {
        $bridge = new self();

        $events->listen('evolution.OnBeforeDocSave', [$bridge, 'onBeforeDocSave']);
        $events->listen('evolution.OnDocSave', [$bridge, 'onDocSave']);
        $events->listen('evolution.OnBeforeDocDelete', [$bridge, 'onBeforeDocDelete']);
        $events->listen('evolution.OnDocDelete', [$bridge, 'onDocDelete']);
        $events->listen('evolution.OnDocUndelete', [$bridge, 'onDocUndelete']);
        $events->listen('evolution.OnDocPublish', [$bridge, 'onDocPublish']);
        $events->listen('evolution.OnDocUnpublish', [$bridge, 'onDocUnpublish']);
    }

    /**
     * @param  array  $params
     * @return void
     */
    public function onBeforeDocSave(array $params)
    {
        if (!array_key_exists('documentData', $params)) {
            return;
        }

        $legacy = [
            'mode' => $this->getMode($params),
            'id' => $params['id'] ?? null,
            'doc' => &$params['documentData'],
        ];

        $this->fire('OnBeforeDocFormSave', $legacy);
    }

    /**
     * @param  array  $params
     * @return void
     */
    public function onDocSave(array $params)
    {
        $legacy = [
            'mode' => $this->getMode($params),
            'id' => $params['id'] ?? null,
        ];

        if ($legacy['mode'] === 'new') {
            $document = $params['document'] ?? null;
            $data = $document instanceof Model ? $document->toArray() : (array) $document;
            $legacy['doc'] = &$data;
        }

        $this->fire('OnDocFormSave', $legacy);
    }

    /**
     * @param  array  $params
     * @return void
     */
    public function onBeforeDocDelete(array $params)
    {
        $this->fire('OnBeforeDocFormDelete', [
            'id' => $params['id'] ?? null,
            'children' => $params['children'] ?? [],
        ]);
    }

    /**
     * @param  array  $params
     * @return void
     */
    public function onDocDelete(array $params)
    {
        $this->fire('OnDocFormDelete', [
            'id' => $params['id'] ?? null,
            'children' => $params['children'] ?? [],
        ]);
    }

    /**
     * @param  array  $params
     * @return void
     */
    public function onDocUndelete(array $params)
    {
        $this->fire('OnDocFormUnDelete', [
            'id' => $params['id'] ?? null,
            'children' => $params['children'] ?? [],
        ]);
    }

    /**
     * @param  array  $params
     * @return void
     */
    public function onDocPublish(array $params)
    {
        $this->fire('OnDocPublished', [
            'docid' => $params['id'] ?? null,
        ]);
    }

    /**
     * @param  array  $params
     * @return void
     */
    public function onDocUnpublish(array $params)
    {
        $this->fire('OnDocUnPublished', [
            'docid' => $params['id'] ?? null,
        ]);
    }

    /**
     * @param  array  $params
     * @return string
     */
    protected function getMode(array $params)
    {
        return ($params['action'] ?? null) === 'create' ? 'new' : 'upd';
    }

    /**
     * @param  string  $event
     * @param  array  $params
     * @return void
     */
    protected function fire($event, array $params)
    {
        EvolutionCMS()->invokeEvent($event, $params);
    }
}
