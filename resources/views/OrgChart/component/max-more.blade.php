 @foreach ($employees as $employee)
     @if (count($employees) > 6)
         <table>
             <tr></tr>
             {{-- array_chunk i think? --}}
         </table>
     @else
         <div
             style="display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center;">
             <img src="{{ $employee['img_src'] ?? 'placeholder.png' }}" alt="employee"
                 style="width:50px; margin-bottom: 4px; border-radius: 50%;">
             <div class="name2" style="text-align: center;">
                 {!! formatPosition($employee['Name'], 20) !!}
             </div>
             <div class="chip2" style="text-align: center;">
                 {!! formatPosition($employee['Position']) !!}
             </div>
         </div>
     @endif
 @endforeach
