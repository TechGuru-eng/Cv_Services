<?php
function smsFollowupMessage(int $level, string $name, string $link, bool $audit=false): string {
    if($level<0 || $level>9)throw new InvalidArgumentException('Niveau de relance invalide.');
    $first=explode(' ',trim($name))[0];
    $messages=[
      'Votre demande est bien enregistree. Nous sommes disponibles pour vous accompagner.',
      'Vous pouvez continuer votre demande de CV quand vous le souhaitez.',
      'Besoin d’aide pour choisir votre formule CV ? Repondez a ce SMS.',
      $audit?'Suite a votre audit, nous pouvons vous aider a ameliorer la presentation de votre CV.':'Nous pouvons vous aider a mettre en valeur votre experience et vos competences.',
      'Vous avez une question sur le contenu du pack ou les documents a fournir ? Contactez-nous.',
      'Votre projet de CV est-il toujours d’actualite ? Nous sommes a votre disposition.',
      'Besoin d’aide pour finaliser votre demande ou votre paiement ? Repondez ici.',
      'Un CV clair facilite la lecture de votre parcours. Nous pouvons vous accompagner.',
      'Souhaitez-vous reprendre votre demande ? Retrouvez votre lien ci-dessous.',
      'Dernier rappel : si vous souhaitez avancer sur votre CV, notre equipe reste disponible.'
    ];
    return 'Bonjour'.($first!==''?' '.$first:'').', '.$messages[$level].' '.$link.' — HireMe. Pour ne plus recevoir de relances, repondez STOP.';
}
