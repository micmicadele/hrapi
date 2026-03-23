<?php

namespace App\Services\Employee;

use InvalidArgumentException;

class ExitInterviewQuestionService
{
    public function questionsFor(string $language): array
    {
        $questions = [
            'ENGLISH' => [
                1 => '1. What made you decide to leave this company? Please check your answer/s.',
                2 => '2. If Another job:',
                3 => '3. Since when had you thought of resigning?',
                4 => '4. What could have been done to prevent your leaving?',
                5 => '5. Were you happy or proud on your job in this company?',
                6 => '6. Was the work given challenging and interesting? if not, why?',
                7 => '7. Did you receive adequate job instructions?',
                8 => '8. Was your job fully explained and properly defined?',
                9 => '9. How would you evaluate the kind of training you got?',
                10 => '10. What aspect of training or additional training program do you think should have been given to you that could have helped you do your job?',
                11 => '11. What are your thoughts on the amount of work expected of you?',
                12 => '12. Did you have enough opportunities to use and develop your capabilities to perform your job?',
                13 => '13. Did you feel a sense of achievement in your accomplishments?',
                14 => '14. If so, were you given due recognition for your achievements/contributions to the department/branch or the company as a whole?',
                15 => '15. How was the recognition expressed?',
                16 => '16. How do you feel about your progress in the company?',
                17 => '17. Were promotions or job upgrading frequent enough?',
                18 => '18. Do you think you were fairly rated in your performance review/appraisal? if no, explain.',
                19 => '19. Was your salary commensurate to your job responsibilities and competence?',
                20 => '20. Were salary increases fair, adequate enough?',
                21 => '21. How is the morale in your department/branch?',
                22 => '22. Do your fellow employee get job satisfaction and do they like the company?',
                23 => '23. If not, list the major complaints and reasons for low morale.',
                24 => '24. Were you satisfied with the management style of your supervisor?',
                25 => '25. Do you think the company and its supervisors were concerned about individual growth and progress?',
                26 => '26. If you had problems with your boss, were you able to discuss these with him/her?',
                27 => '27. Did you supervisor handle your complaints fairly?',
                28 => '28. If you could work with this company again, would you work for the same supervisor?',
                29 => '29. Were there obstacles, other than those already mentioned, that prevented you from doing your job well, if any?',
                30 => '30. Do you think that the benefit program of the company is competitive and adequate?',
                31 => '31. Are current policies and procedures communicated and understood?',
                32 => '32. Are they applied fairly across the board? If no, which policy/ies or procedure/s?',
                33 => '33. Do they improve or hamper productivity? How?',
                34 => '34. What improvements in policies and procedures would you suggest?',
                35 => '35. In general, were working conditions satisfactory? If not, do you have any suggestions so that corrective action can be taken?',
                36 => '36. Would you recommend the company to a friend? If not, what suggestions do you have which will make this company a better place to work in?',
                37 => '37. Do you think top management practice were fair? If not, in what aspect/s?',
                38 => '38. Do you wish to point out a wrong committed to you in the past by Management, your supervisor or peers, so that it will not be repeated in the future?',
                39 => '39. If you could tell the president of this company exactly how you feel about the way the department / branch / company, as a whole, is run, what would you tell him?',
            ],
            'TAGALOG' => [
                1 => '1. Ano ang dahllan ng iyong pagbibitiw sa trabaho?',
                2 => '2. Kung may bagong trabaho:',
                3 => '3. Kailan mo pa naisipang magbitiw sa trabaho?',
                4 => '4. Ano kaya ang bagay na nakapigil sa iyong pagbibitiw?',
                5 => '5. Naging masaya ka ba sa naging trabahong mo dito sa kumpanya?',
                6 => '6. Naging hamon at kawill-wili ba ang trabahong naibigay sayo? Kung hindi, bakit?',
                7 => '7.  Nabigyan ka bang sapat na direksiyon sa pagtatrabaho?',
                8 => '8.  Naipaunawa at naipaliwanag ba ng lubos ang iyong trabaho?',
                9 => '9. Paano mo susukatin ang pagsasanay na iyong naranasan?',
                10 => '10. Anong klaseng pagsasanay ang sa tingin mong dapat naibigay sayo upang mapagbuti ang iyong pagtatrabaho?',
                11 => '11. Sa tingin mo, ang trabahong inasa sayo ay..',
                12 => '12. Nagkaroon ka ba ng sapat na pagkakataon upang magamit at mahasa ang iyong kakayahan sa trabaho?',
                13 => '13. Nakaramdam ka bang saya sa mga natapos mong trabaho?',
                14 => '14. Kung oo, nabigyan ka ba ng sapat na pagkilala sa mga kontribusyong iyong naibahagi?',
                15 => '15. Paano naipahayag ang nasabing pagkilala?',
                16 => '16. Ano ang masasabi mo sa iyong pag-unlad sa kumpanya?',
                17 => '17. Madalas ba ang pagtaas ng posisyon?',
                18 => '18. Sa tingin mo ba ay naging patas ang nagawang paghusga ukol sa trabahong iyong napakita? Kung hindl, bakit?',
                19 => '19. Naaayon ba ang sinasahod mo sa iyong kakayahan at tungkulin sa trabaho?',
                20 => '20. Sapat ba ang pagtaas ng sahod? Kung hindi, bakit?',
                21 => '21. Ano ang masasabi mo sa moral ng lyong departamento/sangay?',
                22 => '22. Nakakaramdam bang kasiyahan sa trabaho at kumpanya and iyong ibang kasamahan?',
                23 => '23. Kung hindi, itala ang mga pangunahing reklamo at dahilan sa pagkakaroon ng mababang moral',
                24 => '24. Kuntento ka ba sa uri ng pamamahala ng iyong superior?',
                25 => '25. Sa tingin mo ba ay may malasakit tungkol sa pag-unlad ng empleyado and kumpanya at superior?',
                26 => '26. Nagkaroon ka bang problema sa iyong boss at naiparating mo ba ito sa kanya?',
                27 => '27. Napangasiwaan ba ng supervisor mo ang iyong mga reklamo?',
                28 => '28. Kung nabigyan ka ng pagkakataon na makapagtrabaho muli sa kumpanyang ito, nanaisin mo ba na siya parin ang maging supervisor mo?',
                29 => '29. Bukod sa mga nabanggit na dahilan, mayroon pa bang ibang bagay na naghadlang sayo upang gawin ng mahusay ang iyong trabaho? Ano Ito?',
                30 => '30. Sa tingin mo ba ay sapat at naaayon ang benepisyong ibinibigay ng kumpanya?',
                31 => '31. Nababatld at naiintindihan ba ang mga patakaran at alltuntunln ng kumpanya?',
                32 => '32. Naipapatupad ba ito ng patas para sa lahat?',
                33 => '33. Nakatutulong ba o nakakaabala sa pagtatrabaho ang mga patakaran at alituntunin? Paano?',
                34 => '34. Anong mga pagbabago sa patakaran at alituntunin ang iyong maipapayo?',
                35 => '35. Sa kabuuan, naging maayos ba ang kundisyon ng iyong pinagtatrabahuhan? Kung hindi, mayroon ka bang suhestiyon?',
                36 => '36. Ipagpapaalam mo ba ang kumpanyang ito sa ibang tao?',
                37 => '37. Sa tingin mo ba ay naging patas ang pamamalakad ng top management?',
                38 => '38. May nais ka bang linawin tungkol sa pagkakamaling nagawa sayo ng management, supervisor, o kasamahan upang hindi na ito maulit?',
                39 => '39. Kung mabibigyan ka ng pagkakataon na iparating sa presidente ng kumpanya ang iyong saloobin ukol sa pamamahayag ng buong kumpanya, anong bagay ang iyong sasabihin sa kanya?',
            ],
        ];

        if (!isset($questions[$language])) {
            throw new InvalidArgumentException('Unsupported exit interview language.');
        }

        return $questions[$language];
    }
}
