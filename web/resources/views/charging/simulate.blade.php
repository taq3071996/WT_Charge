@use('App\Support\Format')
@extends('layouts.app')
@section('title', 'Mô phỏng phiên sạc')

@section('content')
    <h1 class="text-3xl font-bold tracking-tight text-brand">Mô phỏng phiên sạc</h1>
    <p class="mt-1 text-slate-600">Dữ liệu mô phỏng. Trang này gọi cùng API mà core dùng khi sạc xong.</p>

    @if ($errors->hasAny(['api', 'session_code']))
        <p role="alert" class="mt-6 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800">{{ $errors->first('api') ?: $errors->first('session_code') }}</p>
    @endif

    @if ($result = session('result'))
        <div role="status" class="mt-6 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
            <p>Đã sạc {{ Format::kwh($result['kwh']) }}, trừ {{ Format::kwh($result['deducted_kwh']) }}, còn lại {{ Format::kwh($result['remaining_kwh']) }}.</p>
            @if ($result['excess_kwh'] > 0)
                <p class="font-bold">Vượt gói {{ Format::kwh($result['excess_kwh']) }}.</p>
            @endif
            <p class="mt-1 break-all font-normal">Mã phiên: {{ $result['session_code'] }}</p>
        </div>
    @endif

    <div class="mt-6 grid items-start gap-6 lg:grid-cols-5">
        <x-card class="lg:col-span-2">
            <p class="text-sm text-slate-600">Số kWh còn lại</p>
            <p class="text-3xl font-bold text-brand">{{ Format::kwh($remaining) }}</p>

            @if ($stations->isEmpty())
                <p class="mt-5 text-slate-600">Chưa có trạm nào trong CSDL. Hãy nạp dữ liệu trạm trước.</p>
            @else
                <form method="POST" action="{{ route('charging.simulate.store') }}" class="mt-5 space-y-4">
                    @csrf
                    <input type="hidden" name="session_code" value="{{ $sessionCode }}">
                    <x-select name="station_code" label="Trạm sạc" :options="$stations->pluck('name', 'code')" />
                    <x-input name="kwh" type="number" label="Số kWh đã sạc" value="10" step="0.001" min="0.001" max="200" required />
                    <x-button type="submit" class="w-full sm:w-auto">Mô phỏng phiên sạc</x-button>
                </form>
            @endif
        </x-card>

        <section class="min-w-0 lg:col-span-3">
            <h2 class="text-xl font-bold text-slate-900">Các phiên gần đây</h2>
            @if ($sessions->isEmpty())
                <x-card class="mt-4 text-center text-slate-600">Chưa có phiên nào.</x-card>
            @else
                <div class="mt-4 overflow-x-auto rounded-2xl border border-slate-200 bg-white">
                    <table class="w-full whitespace-nowrap text-left text-sm">
                        <thead class="bg-slate-100 text-slate-600">
                            <tr>
                                @foreach (['Kết thúc', 'Trạm', 'Đã sạc', 'Đã trừ', 'Vượt gói'] as $heading)
                                    <th scope="col" class="px-4 py-3 font-semibold">{{ $heading }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            @foreach ($sessions as $session)
                                <tr>
                                    <td class="px-4 py-3">{{ $session->ended_at->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') }}</td>
                                    <td class="px-4 py-3">{{ $session->station_code }}</td>
                                    <td class="px-4 py-3">{{ Format::kwh($session->kwh) }}</td>
                                    <td class="px-4 py-3">{{ Format::kwh($session->kwh_deducted) }}</td>
                                    <td class="px-4 py-3">{{ Format::kwh($session->kwh_excess) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>
@endsection
