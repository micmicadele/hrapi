<footer>
    <table class='page_footer' style='width: 100%; font-size:12px; '>

        <tr style="border-top: solid 1px #A7A7A7;">
            <td style='text-align: left; width: 50%; font-size:9px;'><b>{{ strtoupper($data->name) }}
                    | PAY PERIOD: {{ $data->pay_month }} - {{ $data->pay_year }}</b></td>
            <td style='text-align: right; width: 25%; font-size:9px;'><strong class="page-number"
                    curr_page={{ $cur_page_count }} total-page-count={{ $total_pages }}></strong>
            </td>
        </tr>
    </table>
</footer>
