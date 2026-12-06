@extends('public.layout')

@section('content')
    {{-- The calculator's body lives in the shared partial so the same form and
         result panel render on the homepage's calculator section. --}}
    @include('public.components.calculator', [
        'english' => $english,
        'tents' => $tents,
        'headcount' => $headcount,
        'layout' => $layout,
        'selectedTent' => $selectedTent,
        'estimate' => $estimate,
        'bookingUrl' => $bookingUrl,
    ])
@endsection
