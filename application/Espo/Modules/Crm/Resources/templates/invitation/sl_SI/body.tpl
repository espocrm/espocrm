<p>Zadeva: {{name}}</p>
<p>Začetek: {{#if isAllDay}}{{dateStartFull}}{{else}}{{dateStartFull}} ({{timeZone}}){{/if}}</p>
{{#if isUser}}
    {{#if description}}
    {{markdownText description_RAW}}
    {{/if}}
{{/if}}
<p>
    <a href="{{acceptLink}}" style="font-size: 1.2em">Sprejmi</a> &middot;
    <a href="{{tentativeLink}}" style="font-size: 1.2em">Morda</a> &middot;
    <a href="{{declineLink}}" style="font-size: 1.2em">Zavrni</a>
</p>
{{#if joinUrl}}
    <p>
        <a href="{{joinUrl}}">Pridruži se</a>
    </p>
{{/if}}
{{#if isUser}}
<p><a href="{{recordUrl}}">Prikaži zapis</a></p>
{{/if}}
