<p>נושא: {{name}}</p>
<p>התחלה: {{#if isAllDay}}{{dateStartFull}}{{else}}{{dateStartFull}} ({{timeZone}}){{/if}}</p>
{{#if isUser}}
    {{#if description}}
    {{markdownText description_RAW}}
    {{/if}}
{{/if}}
<p>
    <a href="{{acceptLink}}" style="font-size: 1.2em">אישור</a> &middot;
    <a href="{{tentativeLink}}" style="font-size: 1.2em">אולי</a> &middot;
    <a href="{{declineLink}}" style="font-size: 1.2em">דחייה</a>
</p>
{{#if joinUrl}}
    <p>
        <a href="{{joinUrl}}">הצטרפות</a>
    </p>
{{/if}}
{{#if isUser}}
<p><a href="{{recordUrl}}">הצגת הרשומה</a></p>
{{/if}}
