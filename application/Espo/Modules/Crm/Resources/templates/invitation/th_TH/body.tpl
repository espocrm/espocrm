<p>หัวข้อ: {{name}}</p>
<p>เริ่มต้น: {{#if isAllDay}}{{dateStartFull}}{{else}}{{dateStartFull}} ({{timeZone}}){{/if}}</p>
{{#if isUser}}
    {{#if description}}
    {{markdownText description_RAW}}
    {{/if}}
{{/if}}
<p>
    <a href="{{acceptLink}}" style="font-size: 1.2em">ตอบรับ</a> &middot;
    <a href="{{tentativeLink}}" style="font-size: 1.2em">อาจเข้าร่วม</a> &middot;
    <a href="{{declineLink}}" style="font-size: 1.2em">ปฏิเสธ</a>
</p>
{{#if joinUrl}}
    <p>
        <a href="{{joinUrl}}">เข้าร่วม</a>
    </p>
{{/if}}
{{#if isUser}}
<p><a href="{{recordUrl}}">ดูรายการ</a></p>
{{/if}}
