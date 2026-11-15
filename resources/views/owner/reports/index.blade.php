@extends('layouts.app')

@section('title', 'Laporan Penjualan - Pan Store')

@section('content')
    @php $rp = fn ($angka) => 'Rp '.number_format((int) $angka, 0, ',', '.'); @endphp

    <div class="head">
        <h1>Laporan Penjualan {{ $tahun }}</h1>
        <form method="GET" action="{{ route('owner.reports.index') }}">
            <select name="tahun" onchange="this.form.submit()">
                @foreach ($tahunTersedia as $t)
                    <option value="{{ $t }}" @selected($t === $tahun)>{{ $t }}</option>
                @endforeach
            </select>
        </form>
    </div>

    <p class="hint">
        Hanya pesanan berstatus Berhasil yang dihitung, berdasarkan tanggal selesai. Untung = harga jual dikurangi modal,
        belum termasuk biaya Midtrans dan biaya transaksi APIGames. Klik nama bulan untuk melihat rinciannya.
    </p>

    <div class="scroll">
        <table>
            <thead>
                <tr>
                    <th>Bulan</th>
                    <th class="num">Pesanan</th>
                    <th class="num">Pendapatan</th>
                    <th class="num">Modal</th>
                    <th class="num">Untung</th>
                    <th class="num">Margin</th>
                    <th style="width: 180px;">Pendapatan</th>
                </tr>
            </thead>
            <tbody>
            @foreach ($data as $b => $d)
                <tr>
                    <td><a href="{{ route('owner.reports.month', ['tahun' => $tahun, 'bulan' => $b]) }}">{{ $bulan[$b] }}</a></td>
                    <td class="num">{{ $d['jumlah'] }}</td>
                    <td class="num">{{ $rp($d['pendapatan']) }}</td>
                    <td class="num">{{ $rp($d['modal']) }}</td>
                    <td class="num">{{ $rp($d['untung']) }}</td>
                    <td class="num">{{ $d['pendapatan'] > 0 ? round($d['untung'] / $d['pendapatan'] * 100, 1).'%' : '-' }}</td>
                    <td>
                        <div class="bar"><span style="width: {{ round($d['pendapatan'] / $maks * 100) }}%"></span></div>
                    </td>
                </tr>
            @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <th>Total {{ $tahun }}</th>
                    <th class="num">{{ $total['jumlah'] }}</th>
                    <th class="num">{{ $rp($total['pendapatan']) }}</th>
                    <th class="num">{{ $rp($total['modal']) }}</th>
                    <th class="num">{{ $rp($total['untung']) }}</th>
                    <th class="num">{{ $total['pendapatan'] > 0 ? round($total['untung'] / $total['pendapatan'] * 100, 1).'%' : '-' }}</th>
                    <th></th>
                </tr>
            </tfoot>
        </table>
    </div>
@endsection
