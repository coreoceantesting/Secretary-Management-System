<!DOCTYPE html>
<html lang="mr">

<head>
    <meta charset="UTF-8">
    <title>सर्वसाधारण सभा सूचना</title>
    <style>
        body {
            font-family: "Noto Sans Devanagari", sans-serif;
            margin: 40px;
            line-height: 1.7;
            font-size: 16px;
        }

        .center {
            text-align: center;
        }

        .right {
            text-align: right;
        }

        .bold {
            font-weight: bold;
        }

        .underline {
            text-decoration: underline;
        }

        .mt-20 {
            margin-top: 20px;
        }

        .mt-30 {
            margin-top: 30px;
        }
    </style>
</head>

<body>

    <!-- Header -->
    <div class="center bold underline" style="font-size: 26px;">
        पनवेल महानगरपालिका, पनवेल
    </div>

    <div class="right mt-20">
         <div style="display: inline-block; text-align: left; style="font-size: 20px;">
            जा. क्र. पमपा/सचिव/२०-२६/प्र.क्र.०४/१२४/२६<br>
            महापालिका सचिव कार्यालय,<br>
            दिनांक : {{ date('d/m/Y', strtotime($agenda->date)) }}<br>
            Meeting No. : {{ $agenda->meeting_no ?? $agenda->subject }}
         </div>
    </div>

    <div class="center bold underline mt-30" style="font-size: 20px;">
        पनवेल महानगरपालिकेच्या {{ $agenda->meeting->name ?? 'सर्वसाधारण सभा' }} संबंधी सूचना
    </div>

    <!-- Address -->
    <div class="mt-20">
        प्रति,<br>
        श्री./श्रीमती __________________________<br>
        मा. सदस्यगण,<br>
        पनवेल महानगरपालिका, पनवेल.
    </div>

    <!-- Body -->
    <div class="mt-20">
        महोदय/महोदया,
    </div>

    <div class="mt-20">
        पनवेल महानगरपालिकेची {{ $agenda->meeting->name ?? 'सर्वसाधारण सभा' }}
        {{ date('d/m/Y', strtotime($agenda->date)) }} रोजी
        {{ date('h:i A', strtotime($agenda->time)) }} वाजता, "{{ $agenda->place }}" येथे आयोजित करण्यात आली असून,
        त्यामध्ये खालील विषयांवर विचार विनिमय करण्यात येणार आहे.
    </div>

    <!-- Subject -->
    <div class="center bold underline mt-30" style="font-size: 20px;">
        {{ $agenda->meeting->name ?? '' }}, {{ $agenda->meeting_no ?? '' }}, दिनांक {{ date('d/m/Y', strtotime($agenda->date)) }} ची<br>
        विषय पत्रिका<br>
        विषय
    </div>

    <!-- Points -->
    <div class="mt-20">
        <span class="bold">
            १. मागील {{ $agenda->meeting->name ?? 'सर्वसाधारण सभा' }} चे इतिवृत्त कायम करणे.<br><br>

            २. शासकीय पत्रव्यवहार.<br><br>

            ३. प्रश्नोत्तरे.<br><br>

            ४. मा. आयुक्त महोदयांकडील कार्यालीन कामकाज :<br><br>
        </span>

        @foreach ($goshwaras as $goshwara)
            @if ($goshwara->goshwara)
                &nbsp;&nbsp;&nbsp;&nbsp;{{ $goshwara->sequence_no }}. {{ $goshwara->goshwara->subject }}<br><br>
            @endif
        @endforeach
    </div>

    <div class="mt-30">
        (मा. महापौर महोदय यांच्या मंजुरीने व आदेशानुसार)
    </div>

    @if($agenda->is_secretary_approved && isset($secretaryUser))
        @php
            $imageData = null;
            if ($secretaryUser->digital_signature) {
                $fullPath = storage_path('app/public/'.$secretaryUser->digital_signature);
                if (file_exists($fullPath)) {
                    $imageContent = file_get_contents($fullPath);
                    $imageType = pathinfo($fullPath, PATHINFO_EXTENSION);
                    $imageData = 'data:image/' . $imageType . ';base64,' . base64_encode($imageContent);
                }
            }
            $secretaryName = trim(implode(' ', array_filter([
                $secretaryUser->fname,
                $secretaryUser->mname,
                $secretaryUser->lname,
            ])));
        @endphp
        <div class="mt-20" style="text-align: right;">
            <div style="display: inline-block; text-align: center;">
                @if($imageData)
                    <img src="{{ $imageData }}" alt="Secretary signature" style="height: 60px;"><br>
                @endif
                <span class="bold">{{ $secretaryName }}</span><br>
                महापालिका सचिव<br>
                पनवेल महानगरपालिका
            </div>
            <div class="mt-20" style="text-align: right;">
                महापालिका भवन, पनवेल<br>
                दिनांक : {{ date('d/m/Y', strtotime($agenda->date)) }}
            </div>
        </div>
    @endif

    <div class="mt-30">
        सोबत : विषयांचे गोषवारे.
    </div>

</body>

</html>
