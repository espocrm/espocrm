<p>موضوع: {{name}}</p>
<p>آغاز: {{#if isAllDay}}{{dateStartFull}}{{else}}{{dateStartFull}} ({{timeZone}}){{/if}}</p>
{{#if isUser}}
    {{#if description}}
    {{markdownText description_RAW}}
    {{/if}}
{{/if}}
<p>
    <a href="{{acceptLink}}" style="font-size: 1.2em">قبول کریں</a> &middot;
    <a href="{{tentativeLink}}" style="font-size: 1.2em">شاید</a> &middot;
    <a href="{{declineLink}}" style="font-size: 1.2em">مسترد کریں</a>
</p>
{{#if joinUrl}}
    <p>
        <a href="{{joinUrl}}">شامل ہوں</a>
    </p>
{{/if}}
{{#if isUser}}
<p><a href="{{recordUrl}}">ریکارڈ دیکھیں</a></p>
{{/if}}
