# Deze module kan zowel ingemixt worden in een klasse. De klassen kunnen dan
# gebruik maken van dezelfde routines, die ook dezelfde variabelen delen
#		require 'msg'
#		class T1; include Msg; end
#		class T2; include Msg; end
#		T1.new.set_verbose(true ); T1.new.set_verbose_level( 2)
#		T2.new.verbose( 'hallo', 1)			=> 'vrb(1): hallo'
#
# Eventueel is hij ook op het toplevel in te mixen. De gebruikte klassen
# hoeven dan strict genomen dit niet ook te doen, hoewel dat wel netjes is.
#		require 'msg.rb'
#		include Msg;
#		set_verbose( true)
#		verbose( 'hallo3', 1)

module Msg
	class Msg_m
		@@object = nil
		@optverbose = false
		@verbose_level = 0
		@optdebug = false

		attr_accessor :optverbose, :optdebug
		attr_reader :verbose_level
		private_class_method :new

		def Msg_m.create
			@@object = new unless @@object
			@@object.verbose_level = 0 if @@object.verbose_level == nil
			@@object
		end

		def stderr (string)
			$stderr.puts( string)
		end

		def verbose_level= (level)
			#puts "set level op #{level}"
			@verbose_level = level.to_i
		end

		def verbose (string, level = 0)
			# verbosemeldingen alleen laten zien tot ingestelde
			# verboseniveau
			$stderr.puts( "    vrb(#{level}): #{string}") if @optverbose and
													@verbose_level >= level
			@optverbose and @verbose_level >= level
		end

		def set_verbose (b)
			@optverbose = b
		end

		def verbose?
			@optverbose
		end

		def debug (string)
			$stderr.puts( "    dbg: #{string}") if @optdebug
		end

		def set_debug (b)
			@optdebug = b
		end

		def debug?
			@optdebug
		end
	end

	def msg_m
		Msg_m.create( )
	end

	def self.sluis_door_naar_singleton (naam)
		define_method( naam) do |*attrs|
			#	puts "sluis #{naam.to_s} door"
			msg_m.send( naam, *attrs)
		end
	end

	def set_verbose_level (level)
		msg_m.verbose_level = level
	end

	[:debug, :stderr, :verbose, :verbose_level,
		:set_verbose, :set_debug,
		:verbose?, :debug?].each do |m|
		sluis_door_naar_singleton m
	end
end
