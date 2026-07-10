 @foreach ($employees as $employee)
     <div
         style="display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center;">
         <img src="{{ $employee['img_src'] ?? 'placeholder.png' }}" alt="employee"
             style="border:1px solid black; {{ imgStyle($head->cols, $row['row'], $col['col']) }}; margin-bottom: 4px;">
         <div class="name" style="text-align: center; margin-bottom: 2px;">
             {{ $employee['Name'] }}
         </div>
         <div class="chip" style="text-align: center;">
             {!! formatPosition($employee['Position']) !!}
         </div>
     </div>
 @endforeach
