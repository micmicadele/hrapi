 @if (count($employees) > 6)
 @foreach (array_chunk($employees->unique('empid')->values()->toArray(), 2) as $employeeChunk)
 <tr>
     @foreach ($employeeChunk as $employee)
     <td>
         <div
             style="display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center;">
             <img src="{{ 'placeholder.png' }}" alt="employee"
                 style="width:30px; margin-bottom: 4px; border-radius: 50%;">
             <div class="name2" style="text-align: center; font: 8px;">
                 {!! formatPosition($employee['Name'], 20) !!}
             </div>
             <div class="chip2" style="text-align: center;">
                 {!! formatPosition($employee['Position']) !!}
             </div>
         </div>
     </td>
     @endforeach
     @if (count($employeeChunk) < 2)
         <td>
         </td>
         @endif
 </tr>
 @endforeach
 @else
 @foreach ($employees->unique('empid') as $employee)
 <div
     style="border:1px solid black; display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center;">
     <img src="{{ 'placeholder.png' }}" alt="employee"
         style="width:30px; margin-bottom: 4px; border-radius: 50%;">
     <div class="name2" style="text-align: center; font-size: 8px;">
         {!! formatPosition($employee['Name'], 20) !!}
     </div>
     <div class="chip2" style="text-align: center;">
         {!! formatPosition($employee['Position']) !!}
     </div>
 </div>
 @endforeach
 @endif