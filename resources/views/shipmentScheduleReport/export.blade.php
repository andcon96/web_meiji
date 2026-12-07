<table class="table-bordered">
    <thead>
        <tr>
             <th colspan="23" style="text-align: center;"><b>Check Sheet Hasil Persiapan Proses Delivery Produk Jadi Domestik</b></th> 
        </tr>
        <tr>
             <th colspan="8" ><b>PT  MEIJI  INDONESIAN  PHARMACEUTICAL  INDUSTRIES</b></th> 
        </tr>
        <tr>
           <th colspan="5" style="border: 2px solid black;"><b>Nama dan Paraf Operator Persiapan:</b></th>        
           <th colspan="4" style="border: 2px solid black;"><b>Tanggal Persiapan</b></th>
           <th colspan="4" style="border: 2px solid black;"><b>Tanggal Pengiriman</b></th>
 

            <th colspan="10" style="border: 2px solid black;"><b>Distributor Tujuan</b></th>
  
        </tr>

        <tr>
            <th style="border: 2px solid black;">&nbsp;</th>
            <th style="border: 2px solid black;"></th>
            <th style="border: 2px solid black;"></th>
            <th style="border: 2px solid black;"></th>
            <th style="border: 2px solid black;"></th>
            <th style="border: 2px solid black;"></th>

            <th colspan="2" style="border: 2px solid black;"><b>Jumlah Kemasan</b></th>
            <th style="border: 2px solid black;">&nbsp;</th>
            <th style="border: 2px solid black;"></th>            

            <th colspan="2" style="border: 2px solid black;"><b>Jumlah Kemasan</b></th>
            <th style="border: 2px solid black;"></th>
             <th style="border: 2px solid black;"></th>

           <th colspan="2" style="border: 2px solid black;"><b>Jumlah Kemasan</b></th>
             <th style="border: 2px solid black;"></th>
             <th style="border: 2px solid black;"></th>
             <th style="border: 2px solid black;"></th>
             <th style="border: 2px solid black;"></th>
            

             <th colspan="3" style="border: 2px solid black;"><b>Scan 2D Barcode</b></th>
           
        </tr>

        <tr>
            <th style="border: 2px solid black;"><b>Order</b></th>
            <th style="border:  2px solid black;"><b>Item Number</b></th>
            <th style="border: 2px solid black;"><b>UM</b></th>
            <th style="border: 2px solid black;"><b>Qty Ordered</b></th>
            <th style="border: 2px solid black;"><b>Ship-To</b></th>

            <th style="border: 2px solid black;"><b>No. Lot</b></th>
            <th style="border: 2px solid black;"><b>KA</b></th>
            <th style="border: 2px solid black;"><b>per UM</b></th>
            <th style="border: 2px solid black;"><b>Kode PC</b></th>
            <th style="border: 2px solid black;"><b>No Lot</b></th>

            <th style="border: 2px solid black;"><b>KA</b></th>
            <th style="border: 2px solid black;"><b>per UM</b></th>
            <th style="border: 2px solid black;"><b>Kode PC</b></th>
            <th style="border: 2px solid black;"><b>No Lot</b></th>

            <th style="border: 2px solid black;"><b>KA</b></th>
            <th style="border: 2px solid black;"><b>per UM</b></th>
            <th style="border: 2px solid black;"><b>Kode PC</b></th>
            <th style="border: 2px solid black;"><b>Koli</b></th>
            <th style="border: 2px solid black;"><b>Paraf Opt Pemeriksa</b></th>
            <th style="border: 2px solid black;"><b>Paraf Cek Pecahan (Level Group)</b></th>

            <th style="border: 2px solid black;"><b>No. SO TTAC</b></th>
            <th style="border: 2px solid black;"><b>Paraf Scan</b></th>
            <th style="border: 2px solid black;"><b>Paraf TTAC</b></th>
        </tr>




    <tbody>
        @foreach($rows as $row)
        <tr>
            {{-- <td style="border: 2px solid black;">{{ $row['ssd_sod_nbr'] }}</td>
            <td style="border: 2px solid black;">{{ $row['ssd_sod_part'] }}</td>
            <td>{{ $row['ssd_uom'] }}</td>
            <td>{{ $row['ssd_sod_qty_ord'] }}</td>
            <td>{{ $row['ssd_sod_shipto'] }}</td>
            <td>{{ $row['ssd_sod_lot'] }}</td> --}}

            <td style="border: 2px solid black;">{{ $row->ssd_sod_nbr }}</td>
            <td style="border: 2px solid black;">{{ $row->ssd_sod_part }}</td>
            <td style="border: 2px solid black;">{{ $row->ssd_uom }}</td>
            <td style="border: 2px solid black;">{{ $row->ssd_sod_qty_ord }}</td>
            <td style="border: 2px solid black;">{{ $row->ssd_sod_shipto }}</td>
            <td style="border: 2px solid black;">{{ $row->ssd_sod_lot }}</td>

            <td style="border: 2px solid black;">&nbsp;</td>
            <td style="border: 2px solid black;"></td>
            <td style="border: 2px solid black;"></td>
            <td style="border: 2px solid black;"></td>
            <td style="border: 2px solid black;"></td>
            <td style="border: 2px solid black;"></td>
            <td style="border: 2px solid black;"></td>
            <td style="border: 2px solid black;"></td>
            <td style="border: 2px solid black;"></td>
            <td style="border: 2px solid black;"></td>
            <td style="border: 2px solid black;"></td>
            <td style="border: 2px solid black;"></td>
            <td style="border: 2px solid black;"></td>
            <td style="border: 2px solid black;"></td>
            <td style="border: 2px solid black;"></td>
            <td style="border: 2px solid black;"></td>
            <td style="border: 2px solid black;"></td>
        </tr>
        @endforeach
    </tbody>
    <tr>
        <th colspan="16" style="border: 2px solid black;">
        <th style="border: 2px solid black;">Total</th>
        <th style="border: 2px solid black;">&nbsp;</th>
        <th colspan="5" style="border: 2px solid black;"> </th>
    </tr>
   <tr>
    <!-- KETERANGAN -->
    <td colspan="16" rowspan="8"
        style="border: 2px solid black; vertical-align: top; padding: 5px;">
        <b>Keterangan</b>
        <br>- Pilih no. lot sesuai sistem FIFO (First In First Out) dengan pertimbangan expire date dan atas permintaan Marketing.
        <br>- KA = Kotak Akhir; Koli = Kemasan Terluar yang dikirimkan.
        <br>- UM (Unit of Measurement) = Satuan Penjualan.
        <br>- Apabila produk yang disiapkan lebih dari 3 lot, maka lot ke-4 dan seterusnya diisikan dalam kolom lain di bawahnya atau di lembar check sheet selanjutnya.
        <br>- Kode PC = Kode kemasan pecahan/tidak utuh pada tiap KA yang dituliskan sesuai ketentuan:
        <br>S = beberapa jenis produk, beberapa lot; M = 1 jenis produk, beberapa lot; tanggal pengiriman-A s/d Z = 1 lot, jumlah kurang dari kemasan utuh.
        <br>- No. SO TTAC diisi setiap Lot produk sesuai dengan No. Order, diikuti strip kemudian kode distributor (Ship-To), dan strip kemudian tambahan angka romawi untuk no. order yang sama ke-2 dan seterusnya.
        Contoh pengiriman ke MUP SDJ order ke-2, maka = SO261785-MR41-I.
    </td>

    <!-- CATATAN -->
    <td colspan="5" rowspan="8"
        style="border: 2px solid black; vertical-align: bottom; padding: 5px;">
        Catatan
    </td>

    <!-- GROUP HEAD -->
    <th colspan="2" rowspan="2"
        style="border: 2px solid black; text-align: center; vertical-align: middle;">
        Group Head /<br>Vice Group
    </th>
</tr>

<tr></tr>


<!-- AREA TANDA TANGAN -->
<tr>
    <td colspan="2" rowspan="3"
        style="border: 2px solid black; height: 60px;">
    </td>
</tr>

<tr></tr>
<tr></tr>

<!-- NAMA -->
<tr>
    <td colspan="2"
        style="border: 2px solid black; padding: 5px;">
        Nama :
    </td>
</tr>

<!-- TANGGAL -->
<tr>
    <td colspan="2" rowspan="2"
        style="border: 2px solid black; padding: 5px;">
        Tanggal:
    </td>
</tr>

</table>