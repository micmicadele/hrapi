  {{-- start component header --}}
  <div style='position:absolute; width:100%; display: flex; margin-top: 0mm'>
      <div>
          <img src={{ isset($company_logos[trim($head->CoName)]) ? $company_logos[trim($head->CoName)] : 'eg_logo.png' }}
              height="60" />
          <p style="font-size: 11px;!important">{{ trim($head->Address) }}</p>
      </div>
      <div
          style='color:#222222; text-align:left; position:absolute; width:100%; height:8mm; border:solid 0px; background:lightgray; font-size:17px;'>
          <span style="margin-left:5%; font-weight:bold;">PERSONNEL RECORD</span>
      </div>

  </div>
  {{-- end component header --}}
