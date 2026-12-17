<?php

declare(strict_types=1);

namespace Gletscherphoenix\StateMachine\Exceptions;

use Gletscherphoenix\StateMachine\Contracts\HasTransitions;
use Gletscherphoenix\StateMachine\TransitionSource;
use Illuminate\Container\Container;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * A state machine attribute was asked to move along a transition its enum does not allow.
 */
final class InvalidStateTransition extends RuntimeException
{
    public function __construct(
        public readonly Model $model,
        public readonly string $attribute,
        public readonly ?HasTransitions $from,
        public readonly ?HasTransitions $to,
        public readonly TransitionSource $source = TransitionSource::Transition,
    ) {
        $fromValue = $from->value ?? 'null';
        $toValue = $to->value ?? 'null';

        parent::__construct('Transition of ['.$model::class."::{$attribute}] from [{$fromValue}] to [{$toValue}] is not allowed.");
    }

    /**
     * Render as 409 Conflict (JSON when the request expects it) instead of a server error: the state
     * the request was based on is outdated, e.g. a stale form or a double submit. Map the exception
     * in bootstrap/app.php ($exceptions->map(...)) to render it differently.
     */
    public function render(Request $request): Response
    {
        return Container::getInstance()->make(ExceptionHandler::class)
            ->render($request, new ConflictHttpException('This state transition is not allowed.', $this));
    }

    /**
     * Log context, used by report() and the lenient-mode warning.
     *
     * @return array{model: class-string<Model>, key: mixed, attribute: string, from: int|string|null, to: int|string|null, source: string}
     */
    public function context(): array
    {
        return [
            'model' => $this->model::class,
            'key' => $this->model->getKey(),
            'attribute' => $this->attribute,
            'from' => $this->from?->value,
            'to' => $this->to?->value,
            'source' => $this->source->value,
        ];
    }
}
