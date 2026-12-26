<p>Temats: {{name}}</p>
<p>Sākums: {{#if isAllDay}}{{dateStartFull}}{{else}}{{dateStartFull}} ({{timeZone}}){{/if}}</p>
{{#if isUser}}
    {{#if description}}
    {{markdownText description_RAW}}
    {{/if}}
{{/if}}
<p>
    <a href="{{acceptLink}}" style="font-size: 1.2em">Pieņemt</a> &middot;
    <a href="{{tentativeLink}}" style="font-size: 1.2em">Varbūt</a> &middot;
    <a href="{{declineLink}}" style="font-size: 1.2em">Noraidīt</a>
</p>
{{#if joinUrl}}
    <p>
        <a href="{{joinUrl}}">Pievienoties</a>
    </p>
{{/if}}
{{#if isUser}}
<p><a href="{{recordUrl}}">Skatīt ierakstu</a></p>
{{/if}}
