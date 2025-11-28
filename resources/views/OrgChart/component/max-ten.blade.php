 @foreach ($employees as $employee)
     <div
         style="display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center;">
         <img src="{{ $employee['img_src'] ?? 'placeholder.png' }}" alt="employee"
             style="{{ imgStyle($head->cols, $row['row'], $col['col']) }}; margin-bottom: 4px;">
         <div class="name1" style="text-align: center;">
             {!! formatPosition($employee['Name'], 18) !!}
         </div>
         <div class="chip1" style="text-align: center;">
             {!! formatPosition($employee['Position'], 30) !!}
         </div>
     </div>
 @endforeach
