@props(['user'])

<span {{ $attributes->class([
    'inline-flex size-11 shrink-0 items-center justify-center rounded-full font-semibold',
    'bg-forest text-lime' => $user->id % 2 === 1,
    'bg-lime text-forest' => $user->id % 2 === 0,
]) }} aria-hidden="true">{{ mb_substr($user->name, 0, 1) }}</span>
