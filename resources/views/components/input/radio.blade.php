@props(['id'])

<label for="{{$id}}" class="flex items-center p-3 w-full bg-white border border-blue-grey/30 rounded-lg text-sm cursor-pointer hover:border-aqua-dark hover:bg-mist has-[:checked]:border-navy has-[:checked]:bg-aqua-pale has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-aqua-dark">
	<input type="radio" id="{{$id}}" {{ $attributes->merge(['class' => 'shrink-0 size-4 border-blue-grey/50 text-navy focus:ring-0 focus:ring-offset-0 disabled:opacity-50 disabled:pointer-events-none']) }}>
	<span class="text-sm ms-3 font-medium text-navy">{{ $slot }}</span>
</label>
