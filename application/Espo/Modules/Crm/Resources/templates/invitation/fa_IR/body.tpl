<p>موضوع: {{name}}</p>
<p>شروع: {{#if isAllDay}}{{dateStartFull}}{{else}}{{dateStartFull}} ({{timeZone}}){{/if}}</p>
{{#if isUser}}
    {{#if description}}
    {{markdownText description_RAW}}
    {{/if}}
{{/if}}
<p>
    <a href="{{acceptLink}}" style="font-size: 1.2em">پذیرش</a> &middot;
    <a href="{{tentativeLink}}" style="font-size: 1.2em">شاید</a> &middot;
    <a href="{{declineLink}}" style="font-size: 1.2em">رد</a>
</p>
{{#if joinUrl}}
    <p>
        <a href="{{joinUrl}}">پیوستن</a>
    </p>
{{/if}}
{{#if isUser}}
<p><a href="{{recordUrl}}">مشاهدهٔ رکورد</a></p>
{{/if}}
