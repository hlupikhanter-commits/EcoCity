<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("alter table users add phone varchar(12) not null unique, add role enum('user','admin') default 'user', add is_blocked boolean default false, add reason text, add temporary boolean default false, add index(name), add index(created_at), add index(is_blocked)");
        DB::statement('CREATE TABLE directions (
id bigint unsigned auto_increment primary key,
created_at datetime default current_timestamp,
updated_at datetime default current_timestamp on update current_timestamp,
name varchar(120) unique not null,
photo varchar(100) not null
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
        DB::statement("CREATE TABLE teams (
id bigint unsigned auto_increment primary key,
created_at datetime default current_timestamp,
updated_at datetime default current_timestamp on update current_timestamp,
name varchar(50) not null,
description text null,
captain_id bigint unsigned not null,
ended datetime null,
active_name varchar(50) generated always as (if(ended is null,lower(regexp_replace(trim(name),' +',' ')),null)) stored unique,
index(name),
index(ended),
foreign key (captain_id) references users(id) on delete restrict
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        DB::statement('CREATE TABLE memberships (
id bigint unsigned auto_increment primary key,
created_at datetime default current_timestamp,
updated_at datetime default current_timestamp on update current_timestamp,
team_id bigint unsigned not null,
user_id bigint unsigned not null,
joined datetime not null,
ended datetime null,
reason varchar(100) null,
active_user bigint unsigned generated always as (if(ended is null,user_id,null)) stored unique,
index(team_id,ended),
foreign key (team_id) references teams(id) on delete restrict,
foreign key (user_id) references users(id) on delete restrict
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
        DB::statement("CREATE TABLE requests (
id bigint unsigned auto_increment primary key,
created_at datetime default current_timestamp,
updated_at datetime default current_timestamp on update current_timestamp,
team_id bigint unsigned not null,
user_id bigint unsigned not null,
status enum('pending','approved','rejected','withdrawn','void') not null,
comment text null,
pending bigint unsigned generated always as (if(status='pending',user_id,null)) stored,
unique(team_id,pending),
index(status),
foreign key (team_id) references teams(id) on delete restrict,
foreign key (user_id) references users(id) on delete restrict
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        DB::statement('CREATE TABLE invites (
id bigint unsigned auto_increment primary key,
created_at datetime default current_timestamp,
updated_at datetime default current_timestamp on update current_timestamp,
team_id bigint unsigned not null,
digest char(64) unique not null,
expires datetime not null,
uses int default 0,
max_uses int not null,
revoked boolean default false,
foreign key (team_id) references teams(id) on delete restrict
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
        DB::statement("CREATE TABLE events (
id bigint unsigned auto_increment primary key,
created_at datetime default current_timestamp,
updated_at datetime default current_timestamp on update current_timestamp,
name varchar(150) not null,
direction_id bigint unsigned not null,
description text not null,
starts datetime not null,
ends datetime not null,
address varchar(255) not null,
capacity int not null,
opens datetime not null,
closes datetime not null,
status enum('draft','open','closed','done','cancelled') default 'draft',
reason text null,
image varchar(80) null,
version int default 1,
closed_deadline datetime null,
check(capacity>0),
check(ends>starts),
check(closes>=opens and closes<=starts),
index(starts),
index(status,closes),
index(name),
index(address),
foreign key (direction_id) references directions(id) on delete restrict
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        DB::statement('CREATE TABLE transitions (
id bigint unsigned auto_increment primary key,
created_at datetime default current_timestamp,
updated_at datetime default current_timestamp on update current_timestamp,
event_id bigint unsigned not null,
actor_id bigint unsigned null,
previous varchar(30) not null,
current_status varchar(30) not null,
comment text null,
foreign key (event_id) references events(id) on delete cascade,
foreign key (actor_id) references users(id) on delete restrict
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
        DB::statement("CREATE TABLE registrations (
id bigint unsigned auto_increment primary key,
created_at datetime default current_timestamp,
updated_at datetime default current_timestamp on update current_timestamp,
team_id bigint unsigned not null,
event_id bigint unsigned not null,
status enum('confirmed','waiting','withdrawn','excluded','cancelled','expired') not null,
reason text null,
active_team bigint unsigned generated always as (if(status in ('confirmed','waiting'),team_id,null)) stored,
unique(event_id,active_team),
index(event_id,status,created_at),
index(team_id,status),
foreign key (team_id) references teams(id) on delete restrict,
foreign key (event_id) references events(id) on delete restrict
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        DB::statement('CREATE TABLE participants (
id bigint unsigned auto_increment primary key,
created_at datetime default current_timestamp,
updated_at datetime default current_timestamp on update current_timestamp,
registration_id bigint unsigned not null,
user_id bigint unsigned not null,
present boolean default false,
unique(registration_id,user_id),
foreign key (registration_id) references registrations(id) on delete cascade,
foreign key (user_id) references users(id) on delete restrict
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
        DB::statement("CREATE TABLE applications (
id bigint unsigned auto_increment primary key,
created_at datetime default current_timestamp,
updated_at datetime default current_timestamp on update current_timestamp,
name varchar(100) not null,
email varchar(255) not null,
phone varchar(12) not null,
format varchar(20) not null,
team varchar(50) null,
direction_id bigint unsigned not null,
times json not null,
comment text null,
status enum('pending','approved','rejected') default 'pending',
reason text null,
user_id bigint unsigned null,
pending_email varchar(255) generated always as (if(status='pending',email,null)) stored unique,
index(status,created_at),
index(email),
index(name),
foreign key (direction_id) references directions(id) on delete restrict,
foreign key (user_id) references users(id) on delete restrict
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        DB::statement('CREATE TABLE notices (
id bigint unsigned auto_increment primary key,
created_at datetime default current_timestamp,
updated_at datetime default current_timestamp on update current_timestamp,
user_id bigint unsigned not null,
message text not null,
read_at datetime null,
index(user_id,read_at),
foreign key (user_id) references users(id) on delete restrict
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
        DB::statement('CREATE TABLE audits (
id bigint unsigned auto_increment primary key,
created_at datetime default current_timestamp,
updated_at datetime default current_timestamp on update current_timestamp,
actor_id bigint unsigned null,
action varchar(80) not null,
entity varchar(80) not null,
object_id bigint unsigned null,
before_data json null,
after_data json null,
ip varchar(45) null,
index(action),
index(entity),
index(created_at),
foreign key (actor_id) references users(id) on delete restrict
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
    }

    public function down(): void
    {
        foreach (explode(' ', 'audits notices applications participants registrations transitions events invites requests memberships teams directions') as $table) {
            DB::statement("drop table if exists $table");
        }
        DB::statement('alter table users drop phone,drop role,drop is_blocked,drop temporary,drop reason,drop index name,drop index created_at');
    }
};
